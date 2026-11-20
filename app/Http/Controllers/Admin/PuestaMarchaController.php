<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AlmacenProducto;
use App\Models\Mesa;
use App\Models\Receta;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class PuestaMarchaController extends Controller
{
    public function index(Request $request)
    {
        $recetas = Receta::with('ingredientes.almacenProducto')->orderBy('Nombre')->get();
        $pendientes = $recetas->filter(fn ($r) => $r->precio_platillo === null || ! $r->costoEstimado()['completo']);
        $checks = ['Mesas registradas' => Mesa::where('activa', true)->exists(), 'Menú con precio' => $recetas->isNotEmpty() && $recetas->every(fn ($r) => $r->precio_platillo !== null), 'Recetas con costo completo' => $recetas->isNotEmpty() && $recetas->every(fn ($r) => $r->costoEstimado()['completo']), 'Inventario cargado' => AlmacenProducto::exists(), 'Cajero activo' => User::where('role', 'cajero')->where('status', 'activo')->exists()];
        $pagina = max(1, min((int) $request->input('page', 1), max(1, (int) ceil($pendientes->count() / 12))));
        $pendientes = new LengthAwarePaginator($pendientes->forPage($pagina, 12)->values(), $pendientes->count(), 12, $pagina, ['path' => $request->url()]);

        return view('admin.restaurante.puesta-marcha', compact('checks', 'pendientes'));
    }

    public function precio(Request $request, Receta $receta)
    {
        $receta->update($request->validate(['precio_platillo' => 'required|numeric|gt:0|max:999999.99', 'porciones' => 'required|integer|min:1|max:10000']));

        return back()->with('success','Precio y rendimiento guardados.');
    }
}
