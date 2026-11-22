<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ajuste;
use App\Models\Caja;
use App\Models\Cobro;
use App\Models\Comanda;
use App\Models\EventoOperacion;
use App\Services\CajaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinanzaController extends Controller
{
    public function index()
    {
        $propia = ! auth()->user()->isPrivileged();
        $cajas = Caja::query()->when($propia, fn ($q) => $q->where('user_id', auth()->id()))->select('id');
        return view('admin.restaurante.finanzas', [
            'caja' => Caja::where('user_id', auth()->id())->whereNull('cerrada_at')->first(),
            'cuentas' => Comanda::where('estado', '!=', 'cancelada')->whereNull('cerrada_at')->get(),
            'cerradas' => Comanda::whereNotNull('cerrada_at')->whereHas('items')->when($propia, fn ($q) => $q->whereIn('id', DB::table('cobros')->select('comanda_id')->whereIn('caja_id', clone $cajas)))->latest('id')->limit(50)->get(),
            'cierres' => Caja::whereNotNull('cerrada_at')->when($propia, fn ($q) => $q->where('user_id', auth()->id()))->latest('id')->limit(50)->get(),
            'gastos' => DB::table('gastos_restaurante')->when($propia, fn ($q) => $q->where('user_id', auth()->id()))->latest('id')->limit(50)->get(),
            'movimientos' => DB::table('movimientos_caja')->when($propia, fn ($q) => $q->whereIn('caja_id', clone $cajas))->latest('id')->limit(50)->get(),
            'devoluciones' => DB::table('devoluciones_caja')->when($propia, fn ($q) => $q->whereIn('caja_id', clone $cajas))->latest('id')->limit(50)->get(),
        ]);
    }

    private function admin()
    {
        abort_unless(auth()->user()->isPrivileged(), 403);
    }

    private function caja(): Caja
    {
        return Caja::where('user_id', auth()->id())->whereNull('cerrada_at')->lockForUpdate()->firstOrFail();
    }

    public function descuento(Request $r, Comanda $comanda)
    {
        $this->admin();
        $d = $r->validate(['descuento' => 'required|numeric|min:0|max:999999', 'motivo' => 'required|string|min:5|max:255']);
        DB::transaction(function () use ($comanda, $d) {
            $c = Comanda::lockForUpdate()->findOrFail($comanda->id);
            abort_unless($c->admiteCambios(), 422);
            abort_if($d['descuento'] >= $c->subtotal, 422, 'El descuento debe dejar un saldo positivo.');
            $c->update(['descuento' => $d['descuento'], 'descuento_motivo' => $d['motivo']]);
            EventoOperacion::create(['user_id' => auth()->id(), 'comanda_id' => $c->id, 'accion' => 'descuento_autorizado', 'detalle' => $d['motivo'].' $'.$d['descuento']]);
        });

        return back()->with('success', 'Descuento autorizado.');
    }

    public function movimiento(Request $r)
    {
        $d = $r->validate(['tipo' => 'required|in:ingreso,gasto,retiro', 'importe' => 'required|numeric|gt:0|max:999999', 'motivo' => 'required|string|min:5|max:255', 'referencia' => 'required|string|max:100|unique:movimientos_caja,referencia', 'categoria' => 'nullable|string|max:100']);
        DB::transaction(function () use ($d) {
            $c = $this->caja();
            abort_if($d['tipo'] !== 'ingreso' && $d['importe'] > app(CajaService::class)->esperado($c), 422, 'Efectivo insuficiente.');
            $id = DB::table('movimientos_caja')->insertGetId(['caja_id' => $c->id, 'user_id' => auth()->id(), 'tipo' => $d['tipo'], 'importe' => $d['importe'], 'motivo' => $d['motivo'], 'referencia' => $d['referencia'], 'created_at' => now(), 'updated_at' => now()]);
            if ($d['tipo'] === 'gasto') {
                DB::table('gastos_restaurante')->insert(['user_id' => auth()->id(), 'movimiento_id' => $id, 'fecha' => Ajuste::hoy(), 'categoria' => $d['categoria'] ?? 'General', 'importe' => $d['importe'], 'descripcion' => $d['motivo'], 'referencia' => $d['referencia'], 'created_at' => now(), 'updated_at' => now()]);
            }
        });

        return back()->with('success', 'Movimiento de efectivo registrado.');
    }

    public function gasto(Request $r)
    {
        $this->admin();
        $d = $r->validate(['fecha' => 'required|date', 'categoria' => 'required|string|max:100', 'importe' => 'required|numeric|gt:0|max:999999', 'descripcion' => 'required|string|min:5|max:255', 'referencia' => 'required|string|max:100|unique:gastos_restaurante,referencia']);
        DB::table('gastos_restaurante')->insert($d + ['user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);

        return back()->with('success', 'Gasto externo registrado.');
    }

    public function devolver(Request $r, Comanda $comanda)
    {
        $this->admin();
        $d = $r->validate(['importe' => 'required|numeric|gt:0|max:999999', 'metodo' => 'required|in:efectivo,tarjeta', 'motivo' => 'required|string|min:5|max:255', 'referencia' => 'required|string|max:100|unique:devoluciones_caja,referencia']);
        DB::transaction(function () use ($comanda, $d) {
            $c = Comanda::lockForUpdate()->findOrFail($comanda->id);
            abort_unless($c->cerrada_at, 422, 'La cuenta no está cobrada.');
            $caja = $this->caja();
            $pagado = Cobro::where('comanda_id', $c->id)->where('metodo', $d['metodo'])->sum('importe');
            $devuelto = DB::table('devoluciones_caja')->where('comanda_id', $c->id)->where('metodo', $d['metodo'])->sum('importe');
            abort_if($d['importe'] > round($pagado - $devuelto, 2), 422, 'La devolución supera el cobro disponible de ese método.');
            abort_if($d['metodo'] === 'efectivo' && $d['importe'] > app(CajaService::class)->esperado($caja), 422, 'Efectivo insuficiente.');
            $tipPagada = Cobro::where('comanda_id', $c->id)->where('metodo', $d['metodo'])->sum('propina');
            $tipDevuelta = DB::table('devoluciones_caja')->where('comanda_id', $c->id)->where('metodo', $d['metodo'])->sum('propina');
            $tip = min(max(0, $tipPagada - $tipDevuelta), round($d['importe'] * $tipPagada / max(.01, $pagado), 2));
            DB::table('devoluciones_caja')->insert($d + ['propina' => $tip] + ['comanda_id' => $c->id, 'caja_id' => $caja->id, 'user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
            EventoOperacion::create(['user_id' => auth()->id(), 'comanda_id' => $c->id, 'accion' => 'devolucion_pago', 'detalle' => $d['motivo']]);
        });

        return back()->with('success', 'Devolución registrada; conserva el cobro original y no repone ingredientes preparados.');
    }

    public function separar(Request $r, Comanda $comanda)
    {
        $d = $r->validate(['comensal' => 'required|integer|min:1|max:100']);
        DB::transaction(function () use ($comanda, $d) {
            $c = Comanda::lockForUpdate()->findOrFail($comanda->id);
            abort_unless($c->estado === 'servida' && ! $c->cerrada_at, 422, 'Solo cuentas servidas pendientes de cobro.');
            $items = $c->items()->where('estado', 'servido')->where('comensal', $d['comensal'])->lockForUpdate()->get();
            abort_if($items->isEmpty() || $items->count() === $c->items()->where('estado', 'servido')->count(), 422, 'Selecciona un comensal que represente parte de la cuenta.');
            $subtotal = $items->sum(fn ($i) => $i->subtotal);
            $descuento = round($c->descuento * $subtotal / max(.01, $c->subtotal), 2);
            $n = Comanda::create(['mesa' => $c->mesa.' · comensal '.$d['comensal'], 'mesa_id' => $c->mesa_id, 'mesero_id' => $c->mesero_id, 'comensales' => 1, 'tipo' => $c->tipo, 'estado' => 'servida', 'descuento' => $descuento, 'descuento_motivo' => $c->descuento_motivo]);
            $c->items()->whereIn('id', $items->pluck('id'))->update(['comanda_id' => $n->id]);
            $c->update(['descuento' => round($c->descuento - $descuento, 2), 'comensales' => max(1, $c->comensales - 1)]);
            EventoOperacion::create(['user_id' => auth()->id(), 'comanda_id' => $c->id, 'accion' => 'separada_para_cobro', 'detalle' => (string) $n->id]);
        });

        return back()->with('success', 'Cuenta separada por comensal conservando consumos y descuentos.');
    }

    public function revisar(Request $r, Caja $caja)
    {
        $this->admin();
        $d = $r->validate(['revision' => 'required|string|min:5|max:255']);
        abort_unless($caja->cerrada_at,422,'Primero cierra la caja.');
        $caja->forceFill($d + ['revisada_por' => auth()->id()])->save();

        return back()->with('success','Cierre revisado.');
    }
}
