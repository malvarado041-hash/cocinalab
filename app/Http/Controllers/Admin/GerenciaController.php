<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ajuste;
use App\Models\AlmacenProducto;
use App\Models\Caja;
use App\Models\Cobro;
use App\Models\Comanda;
use App\Models\ComandaItem;
use App\Models\LoteInventario;
use App\Models\MovimientoInventario;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class GerenciaController extends Controller
{
    private function datos(Request $r): array
    {
        $d = $r->validate(['desde' => 'nullable|date_format:Y-m-d', 'hasta' => 'nullable|date_format:Y-m-d']);
        $zona = Ajuste::valor('zona_horaria', 'America/Tijuana');
        $desde = $d['desde'] ?? now($zona)->startOfMonth()->toDateString();
        $hasta = $d['hasta'] ?? now($zona)->toDateString();
        $ini = Carbon::parse($desde, $zona)->startOfDay()->utc();
        $fin = Carbon::parse($hasta, $zona)->endOfDay()->utc();
        abort_if($fin->lt($ini) || $ini->diffInDays($fin) > 366, 422, 'Consulta un rango de hasta 366 días.');
        $cobros = Cobro::whereBetween('created_at', [$ini, $fin])->get();
        $cuentas = Comanda::with(['items.receta', 'mesero'])->whereIn('id', $cobros->pluck('comanda_id'))->get();
        $devoluciones = DB::table('devoluciones_caja')->whereBetween('created_at', [$ini, $fin])->get();
        $gastos = DB::table('gastos_restaurante')->whereBetween('fecha', [$desde, $hasta])->get();
        $items = $cuentas->flatMap(fn ($c) => $c->items->where('estado', '!=', 'cancelado'));
        $costos = MovimientoInventario::whereIn('comanda_item_id', $items->pluck('id'))->where('tipo', 'consumo')->get()->groupBy('comanda_item_id');
        $completo = $items->every(fn ($i) => $i->consumido_at && isset($costos[$i->id]));
        $costo = $costos->flatten(1)->sum(fn ($m) => abs($m->cantidad) * $m->costo_unitario);
        $mermas = MovimientoInventario::where('tipo', 'merma')->whereBetween('updated_at', [$ini, $fin])->get();
        $costoMerma = $mermas->sum(fn ($m) => abs($m->cantidad) * $m->costo_unitario);
        $ventas = $cobros->sum(fn ($p) => $p->importe - $p->propina);
        $devolucion = $devoluciones->sum(fn ($p) => $p->importe - $p->propina);
        $neto = $ventas - $devolucion;
        $gasto = $gastos->sum('importe');
        $propina = $cobros->sum('propina') - $devoluciones->sum('propina');
        $resumen = ['Ventas cobradas sin propina' => round($ventas, 2), 'Devoluciones sin propina' => round($devolucion, 2), 'Ventas netas del período' => round($neto, 2), 'Propinas netas recibidas' => round($propina, 2), 'Cuentas cobradas' => $cuentas->count(), 'Ticket medio de cobros sin propina' => $cuentas->isEmpty() ? 0 : round($ventas / $cuentas->count(), 2), 'Costo de platillos vendidos' => $completo ? round($costo, 2) : null, 'Costo registrado de merma' => round($costoMerma, 2), 'Gastos registrados' => round($gasto, 2), 'Resultado operativo estimado' => $completo ? round($neto - $costo - $costoMerma - $gasto, 2) : null];
        $porDia = $cobros->groupBy(fn ($p) => $p->created_at->copy()->timezone($zona)->toDateString())->map(fn ($g) => round($g->sum(fn ($p) => $p->importe - $p->propina), 2));
        $porMesero = $cuentas->groupBy('mesero_id')->map(fn ($g) => ['nombre' => $g->first()->mesero?->name ?? 'Usuario anterior', 'cuentas' => $g->count(), 'ventas' => round($g->sum(fn ($c) => $c->total), 2), 'comensales' => $g->sum('comensales')]);
        $porMesa = $cuentas->whereNotNull('mesa_id')->groupBy('mesa_id')->map(fn ($g) => ['nombre' => $g->first()->mesa, 'rotaciones' => $g->count(), 'minutos' => round($g->avg(fn ($c) => max(0, $c->created_at->diffInMinutes($c->cerrada_at))), 1)]);
        $tiempos = ComandaItem::whereBetween('listo_at', [$ini, $fin])->whereNotNull('iniciado_at')->get()->groupBy('estacion')->map(fn ($g) => ['platillos' => $g->count(), 'minutos' => round($g->avg(fn ($i) => max(0, $i->iniciado_at->diffInMinutes($i->listo_at))), 1)]);
        $platillos = $items->groupBy('receta_id')->map(function ($grupo) use ($cuentas, $costos) {
            $venta = $grupo->sum(function ($i) use ($cuentas) {
                $c = $cuentas->firstWhere('id', $i->comanda_id);

                return $i->subtotal * (1 - $c->descuento / max(.01, $c->subtotal));
            });
            $ok = $grupo->every(fn ($i) => $i->consumido_at && isset($costos[$i->id]));
            $coste = $grupo->sum(fn ($i) => isset($costos[$i->id]) ? $costos[$i->id]->sum(fn ($m) => abs($m->cantidad) * $m->costo_unitario) : 0);

            return ['nombre' => $grupo->first()->receta?->Nombre ?? 'Producto anterior', 'cantidad' => $grupo->sum('cantidad'), 'venta' => round($venta, 2), 'costo' => $ok ? round($coste, 2) : null, 'margen' => $ok ? round($venta - $coste, 2) : null];
        })->sortByDesc('cantidad');
        $alertas = ['Productos bajo mínimo' => AlmacenProducto::bajoStock()->count(), 'Lotes vencidos con existencias' => LoteInventario::where('disponible', '>', 0)->where('caducidad', '<', Ajuste::hoy())->count(), 'Cierres pendientes de revisión' => Caja::whereNotNull('cerrada_at')->whereNull('revisada_por')->count(), 'Mantenimiento urgente pendiente' => DB::table('incidencias_mantenimiento')->where('prioridad', 'alta')->where('estado', '!=', 'resuelta')->count(), 'Pedidos externos activos' => DB::table('pedidos_externos')->whereNotIn('estado', ['entregado', 'cancelado'])->count()];

        return compact('desde', 'hasta', 'zona', 'resumen', 'porDia', 'porMesero', 'porMesa', 'tiempos', 'platillos', 'alertas', 'gastos', 'mermas');
    }

    public function index(Request $r)
    {
        return view('admin.restaurante.gerencia', $this->datos($r));
    }

    public function csv(Request $r)
    {
        $d = $this->datos($r);

        return response()->streamDownload(function () use ($d) {
            $f = fopen('php://output', 'w');
            fputcsv($f, ['Desde', $d['desde'], 'Hasta', $d['hasta'], 'Zona', $d['zona']]);
            fputcsv($f, ['Indicador', 'Valor']);
            foreach ($d['resumen'] as $k => $v) {
                fputcsv($f, [$k, $v ?? 'Costo incompleto']);
            }fputcsv($f, ['Fecha', 'Ventas cobradas sin propina']);
            foreach ($d['porDia'] as $dia => $venta) {
                fputcsv($f, [$dia, $venta]);
            }fclose($f);
        }, 'gerencia.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
