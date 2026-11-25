<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ajuste;
use App\Models\AlmacenProducto;
use App\Models\ComandaItem;
use App\Models\Ingrediente;
use App\Models\LoteInventario;
use App\Models\MovimientoInventario;
use App\Models\Receta;
use App\Services\ConsumoInventario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MenuController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['q' => 'nullable|string|max:100']);

        return view('admin.restaurante.menu', ['listado' => Receta::when($request->filled('q'), fn ($q) => $q->where('Nombre', 'like', '%'.$request->q.'%'))->orderBy('Nombre')->paginate(12)->withQueryString(), 'recetas' => Receta::orderBy('Nombre')->get(), 'productos' => AlmacenProducto::orderBy('nombre')->get(), 'producciones' => DB::table('producciones')->latest('id')->limit(50)->get()]);
    }

    public function fichas(Request $r)
    {
        $r->validate(['q' => 'nullable|string|max:100']);
        $recetas = Receta::with(['ingredientes', 'imagenes'])->when($r->filled('q'), fn ($q) => $q->where('Nombre', 'like', '%'.$r->q.'%'))->orderByDesc('id')->paginate(12)->withQueryString();
        return view('admin.restaurante.fichas', compact('recetas'));
    }

    private function administrar()
    {
        abort_unless(auth()->user()->isPrivileged(), 403);
    }

    public function actualizar(Request $r, Receta $receta)
    {
        $this->administrar();
        $d = $r->validate(['vendible' => 'required|boolean', 'precio_platillo' => 'nullable|numeric|gt:0|max:999999.99', 'estacion' => 'required|in:caliente,fria,barra,postres', 'alergenos' => 'nullable|string|max:2000', 'categoria_menu' => 'nullable|string|max:100']);
        abort_if($d['vendible'] && empty($d['precio_platillo']), 422, 'Asigna precio para ofrecerlo.');
        $receta->update($d);

        return back()->with('success', 'Menú actualizado.');
    }

    public function crear(Request $r)
    {
        $this->administrar();
        $d = $r->validate(['nombre' => 'required|string|max:100', 'precio' => 'required|numeric|gt:0|max:999999.99', 'clase' => 'required|in:producto,variante,combo,subreceta,extra', 'producto_id' => 'nullable|exists:almacen_productos,id', 'cantidad' => 'nullable|numeric|gt:0|max:999999', 'partes' => 'nullable|array|max:10', 'partes.*.base_id' => 'nullable|exists:recetas,id', 'partes.*.porciones' => 'nullable|numeric|gt:0|max:10000', 'estacion' => 'required|in:caliente,fria,barra,postres']);
        DB::transaction(function () use ($d) {
            $r = Receta::create(['Nombre' => $d['nombre'], 'TipoC' => 'Comida', 'porciones' => 1, 'precio_platillo' => $d['precio'], 'estacion' => $d['estacion'], 'vendible' => ! in_array($d['clase'], ['subreceta', 'extra']), 'es_extra' => $d['clase'] === 'extra', 'categoria_menu' => $d['clase']]);
            $ingredientes = [];
            $alergenos = [];
            if ($d['clase'] === 'producto') {
                abort_unless(! empty($d['producto_id']) && ! empty($d['cantidad']), 422, 'Selecciona producto y cantidad en su unidad de inventario.');
                $p = AlmacenProducto::findOrFail($d['producto_id']);
                $i = Ingrediente::firstOrCreate(['almacen_producto_id' => $p->id], ['Nombre' => $p->nombre]);
                $ingredientes[$i->id] = ['cantidad_num' => $d['cantidad'], 'cantidad' => (string) $d['cantidad'], 'unidad' => $p->unidad];
            } else {
                foreach ($d['partes'] ?? [] as $parte) {
                    if (empty($parte['base_id'])) {
                        continue;
                    }abort_unless(! empty($parte['porciones']), 422, 'Escribe las porciones de cada componente.');
                    $base = Receta::with('ingredientes.almacenProducto')->findOrFail($parte['base_id']);
                    abort_unless($base->costoEstimado()['completo'], 422, 'Completa primero las cantidades y unidades de la receta base.');
                    $alergenos[] = $base->alergenos;
                    DB::table('receta_componentes')->insert(['receta_id' => $r->id, 'base_id' => $base->id, 'porciones' => $parte['porciones']]);
                    foreach ($base->ingredientes as $i) {
                        $p = $i->almacenProducto;
                        $cant = ($i->pivot->cantidad_num ?? Receta::parseCantidad($i->pivot->cantidad)) * Receta::factorConversion($i->pivot->unidad, $p->unidad) * $parte['porciones'] / max(1, $base->porciones);
                        $acumulada = ($ingredientes[$i->id]['cantidad_num'] ?? 0) + $cant;
                        $ingredientes[$i->id] = ['cantidad_num' => $acumulada, 'cantidad' => (string) $acumulada, 'unidad' => $p->unidad];
                    }
                }abort_if(! $ingredientes, 422, 'Selecciona al menos una receta base.');
            }
            $r->ingredientes()->sync($ingredientes);
            $r->update(['alergenos' => implode(', ', array_unique(array_filter($alergenos)))]);
        });

        return back()->with('success', 'Producto de menú creado con composición propia.');
    }

    public function producir(Request $r)
    {
        $d = $r->validate(['receta_id' => 'required|exists:recetas,id', 'producto_id' => 'required|exists:almacen_productos,id', 'porciones' => 'required|numeric|gt:0|max:10000', 'cantidad_real' => 'required|numeric|gt:0|max:999999', 'lote' => 'required|string|max:100', 'caducidad' => 'nullable|date|after_or_equal:'.Ajuste::hoy()]);
        DB::transaction(function () use ($d) {
            $receta = Receta::with('ingredientes.almacenProducto')->findOrFail($d['receta_id']);
            abort_if($receta->ingredientes->contains(fn ($i) => $i->almacen_producto_id == $d['producto_id']), 422, 'El producto de salida no puede ser un ingrediente de entrada.');
            AlmacenProducto::orderBy('id')->lockForUpdate()->get();
            $p = AlmacenProducto::findOrFail($d['producto_id']);
            abort_if(LoteInventario::where('almacen_producto_id', $p->id)->where('codigo', $d['lote'])->exists(), 422, 'Usa un lote nuevo para esta producción.');
            $id = DB::table('producciones')->insertGetId(['receta_id' => $receta->id, 'almacen_producto_id' => $p->id, 'user_id' => auth()->id(), 'porciones' => $d['porciones'], 'cantidad_real' => $d['cantidad_real'], 'lote' => $d['lote'], 'caducidad' => $d['caducidad'] ?? null, 'created_at' => now(), 'updated_at' => now()]);
            $item = new ComandaItem;
            $item->receta_id = $receta->id;
            $item->cantidad = $d['porciones'];
            $item->produccion_id = $id;
            app(ConsumoInventario::class)->descontar($item);
            $costo = MovimientoInventario::where('produccion_id', $id)->get()->sum(fn ($m) => abs($m->cantidad) * $m->costo_unitario);
            $p->stock += $d['cantidad_real'];
            $p->precio_unitario = round($costo / $d['cantidad_real'], 4);
            $p->save();
            $m = MovimientoInventario::create(['almacen_producto_id' => $p->id, 'produccion_id' => $id, 'user_id' => auth()->id(), 'tipo' => 'produccion', 'cantidad' => $d['cantidad_real'], 'stock_resultante' => $p->stock, 'costo_unitario' => $p->precio_unitario, 'motivo' => 'Producción '.$d['lote']]);
            $l = LoteInventario::create(['almacen_producto_id' => $p->id, 'codigo' => $d['lote'], 'caducidad' => $d['caducidad'] ?? null, 'disponible' => $d['cantidad_real']]);
            DB::table('movimiento_lotes')->insert(['movimiento_id' => $m->id, 'lote_id' => $l->id, 'cantidad' => $d['cantidad_real']]);
        });

        return back()->with('success','Producción registrada con rendimiento real y lote.');
    }
}
