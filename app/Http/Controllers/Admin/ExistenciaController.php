<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AlmacenProducto;
use App\Models\MovimientoInventario;
use App\Services\ExistenciasArea;
use App\Services\LotesInventario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExistenciaController extends Controller
{
    public function index(Request $r)
    {
        $r->validate(['ubicacion_id' => 'nullable|exists:ubicaciones,id', 'q' => 'nullable|string|max:100']);
        $area = $r->filled('ubicacion_id') ? (int) $r->ubicacion_id : null;

        return view('admin.restaurante.existencias', ['ubicaciones' => DB::table('ubicaciones')->get(), 'listado' => AlmacenProducto::when($r->filled('q'), fn ($q) => $q->where('nombre', 'like', '%'.$r->q.'%'))->orderBy('nombre')->paginate(12)->withQueryString(), 'productos' => AlmacenProducto::orderBy('nombre')->get(), 'area' => $area, 'saldos' => app(ExistenciasArea::class), 'solicitudes' => DB::table('solicitudes_conteo')->latest('id')->limit(100)->get(), 'conteos' => DB::table('conteos_inventario')->latest('id')->limit(50)->get(), 'traslados' => DB::table('traslados_inventario')->latest('id')->limit(50)->get()]);
    }

    public function ubicacion(Request $r)
    {
        abort_unless(auth()->user()->isPrivileged(), 403);
        $d = $r->validate(['nombre' => 'required|string|max:100|unique:ubicaciones,nombre', 'estacion' => 'nullable|in:caliente,fria,barra,postres|unique:ubicaciones,estacion']);
        DB::table('ubicaciones')->insert($d + ['created_at' => now(), 'updated_at' => now()]);

        return back()->with('success', 'Área creada. Transfiere existencias antes de preparar en ella.');
    }

    public function trasladar(Request $r)
    {
        $d = $r->validate(['producto_id' => 'required|exists:almacen_productos,id', 'origen_id' => 'nullable|exists:ubicaciones,id', 'destino_id' => 'nullable|exists:ubicaciones,id', 'cantidad' => 'required|numeric|gt:0|max:999999', 'motivo' => 'required|string|min:5|max:255']);
        DB::transaction(function () use ($d) {
            $p = AlmacenProducto::lockForUpdate()->findOrFail($d['producto_id']);
            $id = DB::table('traslados_inventario')->insertGetId($d + ['user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
            app(ExistenciasArea::class)->trasladar($p, empty($d['origen_id']) ? null : (int) $d['origen_id'], empty($d['destino_id']) ? null : (int) $d['destino_id'], (float) $d['cantidad'], $id);
        });

        return back()->with('success', 'Traslado registrado conservando lotes y stock total.');
    }

    public function aprobar(Request $r, int $solicitud)
    {
        abort_unless(auth()->user()->isPrivileged(), 403);
        return DB::transaction(function () use ($r, $solicitud) {
            $conteo = DB::table('solicitudes_conteo')->where('id', $solicitud)->lockForUpdate()->first();
            abort_unless($conteo, 404);
            abort_unless($conteo->estado === 'pendiente', 422, 'Conteo ya aprobado.');
            $r->replace(collect($conteo)->only(['producto_id', 'ubicacion_id', 'teorico', 'real', 'motivo'])->all());
            $respuesta = $this->contar($r);
            DB::table('solicitudes_conteo')->where('id', $solicitud)->update(['estado' => 'aprobada', 'aprobado_por' => auth()->id(), 'updated_at' => now()]);
            return $respuesta;
        });
    }

    public function contar(Request $r)
    {
        $d = $r->validate(['producto_id' => 'required|exists:almacen_productos,id', 'ubicacion_id' => 'nullable|exists:ubicaciones,id', 'teorico' => 'required|numeric|min:0', 'real' => 'required|numeric|min:0|max:999999', 'motivo' => 'required|string|min:5|max:255']);
        if (! auth()->user()->isPrivileged()) {
            DB::table('solicitudes_conteo')->insert($d + ['user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
            return back()->with('success', 'Conteo enviado a administración. El stock no cambia hasta su aprobación.');
        }
        DB::transaction(function () use ($d) {
            $p = AlmacenProducto::lockForUpdate()->findOrFail($d['producto_id']);
            $area = empty($d['ubicacion_id']) ? null : (int) $d['ubicacion_id'];
            $a = app(ExistenciasArea::class);
            $saldo = $a->saldo($p, $area);
            abort_if(abs($saldo - $d['teorico']) > 0.000001, 422, 'El stock cambió durante el conteo. Actualiza y vuelve a contar.');
            $delta = round($d['real'] - $saldo, 6);
            DB::table('conteos_inventario')->insert($d + ['user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
            if (abs($delta) < 0.000001) {
                return;
            }$m = MovimientoInventario::create(['almacen_producto_id' => $p->id, 'ubicacion_id' => $area, 'user_id' => auth()->id(), 'tipo' => 'ajuste', 'cantidad' => $delta, 'stock_resultante' => $p->stock + $delta, 'costo_unitario' => $p->precio_unitario, 'motivo' => $d['motivo']]);
            if ($delta < 0) {
                app(LotesInventario::class)->retirar($p, -$delta, $m, true);
            } else {
                $a->variar($p->id, $area, $delta);
            }$p->stock += $delta;
            $p->save();
        });

        return back()->with('success','Conteo conciliado con trazabilidad de diferencias.');
    }
}
