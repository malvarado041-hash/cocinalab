<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ajuste;
use App\Models\AlmacenProducto;
use App\Models\LoteInventario;
use App\Models\MovimientoInventario;
use App\Models\Proveedor;
use App\Services\ExistenciasArea;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CompraController extends Controller
{
    public function index()
    {
        $ordenes = DB::table('ordenes_compra')->latest('id')->limit(100)->get();
        $lineas = DB::table('compra_lineas')->whereIn('orden_id', $ordenes->pluck('id'))->get();
        $proveedores = Proveedor::all();
        $saldos = $proveedores->mapWithKeys(fn ($p) => [$p->id => $this->saldo($p->id)]);

        return view('admin.restaurante.compras', compact('ordenes', 'lineas', 'proveedores', 'saldos') + ['comparacion' => DB::table('compra_lineas as l')->join('ordenes_compra as o', 'o.id', '=', 'l.orden_id')->join('proveedores as v', 'v.id', '=', 'o.proveedor_id')->join('almacen_productos as p', 'p.id', '=', 'l.producto_id')->select('p.nombre', 'p.unidad', 'v.nombre as proveedor')->selectRaw('MIN(l.precio) as minimo, MAX(l.precio) as maximo')->groupBy('p.id', 'p.nombre', 'p.unidad', 'v.id', 'v.nombre')->get(), 'productos' => AlmacenProducto::all(), 'recepciones' => DB::table('compra_recepciones')->latest('id')->limit(100)->get(), 'pagos' => DB::table('proveedor_pagos')->latest('id')->limit(50)->get()]);
    }

    private function saldo(int $id): float
    {
        return round(DB::table('compra_lineas as l')->join('ordenes_compra as o', 'o.id', '=', 'l.orden_id')->where('o.proveedor_id', $id)->selectRaw('COALESCE(SUM((l.recibida-l.devuelta)*l.precio),0) as total')->value('total') - DB::table('proveedor_pagos')->where('proveedor_id', $id)->sum('importe'), 2);
    }

    public function crear(Request $r)
    {
        $d = $r->validate(['proveedor_id' => 'required|exists:proveedores,id', 'motivo' => 'required|string|min:5|max:2000', 'lineas' => 'required|array|min:1|max:20', 'lineas.*.producto_id' => 'nullable|exists:almacen_productos,id', 'lineas.*.cantidad' => 'nullable|numeric|gt:0|max:999999', 'lineas.*.precio' => 'nullable|numeric|min:0|max:999999']);
        Proveedor::findOrFail($d['proveedor_id']);
        DB::transaction(function () use ($d) {
            $validas = collect($d['lineas'])->filter(fn ($l) => ! empty($l['producto_id']));
            abort_if($validas->isEmpty(), 422, 'Agrega productos a la solicitud.');
            $id = DB::table('ordenes_compra')->insertGetId(['proveedor_id' => $d['proveedor_id'], 'user_id' => auth()->id(), 'motivo' => $d['motivo'], 'created_at' => now(), 'updated_at' => now()]);
            foreach ($validas as $l) {
                abort_unless(! empty($l['cantidad']) && isset($l['precio']), 422, 'Completa cantidades y precios.');
                DB::table('compra_lineas')->insert(['orden_id' => $id, 'producto_id' => $l['producto_id'], 'cantidad' => $l['cantidad'], 'precio' => $l['precio']]);
            }
        });

        return back()->with('success', 'Solicitud de compra creada.');
    }

    public function aprobar(int $orden)
    {
        abort_unless(auth()->user()->isPrivileged(), 403);
        $n = DB::table('ordenes_compra')->where('id', $orden)->where('estado', 'solicitada')->update(['estado' => 'aprobada', 'updated_at' => now()]);
        abort_unless($n, 422, 'La solicitud ya fue procesada.');

        return back()->with('success', 'Orden aprobada.');
    }

    public function recibir(Request $r, int $linea)
    {
        $d = $r->validate(['cantidad' => 'required|numeric|gt:0|max:999999', 'referencia' => 'required|string|max:100|unique:compra_recepciones,referencia', 'factura' => 'nullable|string|max:100', 'lote' => 'required|string|max:100', 'caducidad' => 'nullable|date|after_or_equal:'.Ajuste::hoy()]);
        DB::transaction(function () use ($linea, $d) {
            $l = DB::table('compra_lineas')->where('id', $linea)->first();
            abort_unless($l, 404);
            Proveedor::lockForUpdate()->findOrFail(DB::table('ordenes_compra')->where('id', $l->orden_id)->value('proveedor_id'));
            $o = DB::table('ordenes_compra')->where('id', $l->orden_id)->lockForUpdate()->first();
            $l = DB::table('compra_lineas')->where('id', $linea)->lockForUpdate()->first();
            abort_unless(in_array($o->estado, ['aprobada', 'parcial']) && $l->recibida + $d['cantidad'] <= $l->cantidad + 0.0000001, 422, 'Cantidad superior al pendiente o compra no aprobada.');
            $p = AlmacenProducto::lockForUpdate()->findOrFail($l->producto_id);
            $lote = LoteInventario::firstOrNew(['almacen_producto_id' => $p->id, 'codigo' => $d['lote']]);
            abort_if($lote->exists && $lote->caducidad?->toDateString() !== ($d['caducidad'] ?? null), 422, 'El lote tiene otra caducidad.');
            $lote->caducidad = $d['caducidad'] ?? null;
            $lote->disponible = ($lote->disponible ?? 0) + $d['cantidad'];
            $lote->save();
            DB::table('compra_recepciones')->insert(['user_id' => auth()->id(), 'linea_id' => $l->id, 'lote_id' => $lote->id, 'cantidad' => $d['cantidad'], 'referencia' => $d['referencia'], 'factura' => $d['factura'] ?? null, 'created_at' => now(), 'updated_at' => now()]);
            $m = MovimientoInventario::create(['almacen_producto_id' => $p->id, 'user_id' => auth()->id(), 'proveedor_id' => $o->proveedor_id, 'tipo' => 'entrada', 'cantidad' => $d['cantidad'], 'stock_resultante' => $p->stock + $d['cantidad'], 'costo_unitario' => $l->precio, 'precio_anterior' => $p->precio_unitario, 'motivo' => 'Recepción orden #'.$o->id.' '.$d['referencia']]);
            DB::table('movimiento_lotes')->insert(['movimiento_id' => $m->id, 'lote_id' => $lote->id, 'cantidad' => $d['cantidad']]);
            $p->update(['stock' => $p->stock + $d['cantidad'], 'precio_unitario' => $l->precio]);
            DB::table('compra_lineas')->where('id', $l->id)->update(['recibida' => $l->recibida + $d['cantidad']]);
            $pendiente = DB::table('compra_lineas')->where('orden_id', $o->id)->whereColumn('recibida', '<', 'cantidad')->exists();
            DB::table('ordenes_compra')->where('id', $o->id)->update(['estado' => $pendiente ? 'parcial' : 'recibida', 'updated_at' => now()]);
        });

        return back()->with('success', 'Recepción aplicada al inventario y saldo.');
    }

    public function devolver(Request $r, int $recepcion)
    {
        $d = $r->validate(['cantidad' => 'required|numeric|gt:0|max:999999', 'motivo' => 'required|string|min:5|max:255']);
        DB::transaction(function () use ($recepcion, $d) {
            $a = DB::table('compra_recepciones')->where('id', $recepcion)->first();
            abort_unless($a, 404);
            $l = DB::table('compra_lineas')->where('id', $a->linea_id)->first();
            $proveedor = DB::table('ordenes_compra')->where('id', $l->orden_id)->value('proveedor_id');
            Proveedor::lockForUpdate()->findOrFail($proveedor);
            $a = DB::table('compra_recepciones')->where('id', $recepcion)->lockForUpdate()->first();
            $p = AlmacenProducto::lockForUpdate()->findOrFail($l->producto_id);
            $lote = LoteInventario::lockForUpdate()->findOrFail($a->lote_id);
            abort_if($d['cantidad'] > $a->cantidad - $a->devuelta || $d['cantidad'] > app(ExistenciasArea::class)->saldo($p, null) || $d['cantidad'] > app(ExistenciasArea::class)->lote($lote, null), 422, 'Cantidad no disponible para devolución.');
            $p->stock -= $d['cantidad'];
            $p->save();
            $lote->disponible -= $d['cantidad'];
            $lote->save();
            DB::table('compra_recepciones')->where('id', $a->id)->increment('devuelta', $d['cantidad']);
            DB::table('compra_lineas')->where('id', $l->id)->increment('devuelta', $d['cantidad']);
            $m = MovimientoInventario::create(['almacen_producto_id' => $p->id, 'user_id' => auth()->id(), 'proveedor_id' => $proveedor, 'tipo' => 'devolucion', 'cantidad' => -$d['cantidad'], 'stock_resultante' => $p->stock, 'costo_unitario' => $l->precio, 'motivo' => $d['motivo']]);
            DB::table('movimiento_lotes')->insert(['movimiento_id' => $m->id, 'lote_id' => $lote->id, 'cantidad' => -$d['cantidad']]);
        });

        return back()->with('success', 'Devolución registrada.');
    }

    public function pago(Request $r)
    {
        abort_unless(auth()->user()->isPrivileged(), 403);
        $d = $r->validate(['proveedor_id' => 'required|exists:proveedores,id', 'importe' => 'required|numeric|gt:0|max:99999999', 'referencia' => 'required|string|max:100|unique:proveedor_pagos,referencia']);
        DB::transaction(function () use ($d) {
            Proveedor::lockForUpdate()->findOrFail($d['proveedor_id']);
            abort_if($d['importe'] > $this->saldo($d['proveedor_id']), 422, 'El pago supera el saldo pendiente.');
            DB::table('proveedor_pagos')->insert($d + ['user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
        });

        return back()->with('success','Pago externo registrado; no se realizó ninguna transferencia.');
    }
}
