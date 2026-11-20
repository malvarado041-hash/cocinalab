<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Receta,Mesa,User,AlmacenProducto};
use Illuminate\Http\Request;
class PuestaMarchaController extends Controller
{
    public function index()
    {
        $recetas = Receta::with('ingredientes.almacenProducto')->orderBy('Nombre')->get();
        $pendientes = $recetas->filter(fn($r) => $r->precio_platillo === null || !$r->costoEstimado()['completo']);
        $checks = ['Mesas registradas'=>Mesa::where('activa',true)->exists(), 'Menú con precio'=>$recetas->isNotEmpty() && $recetas->every(fn($r)=>$r->precio_platillo !== null), 'Recetas con costo completo'=>$recetas->isNotEmpty() && $recetas->every(fn($r)=>$r->costoEstimado()['completo']), 'Inventario cargado'=>AlmacenProducto::exists(), 'Cajero activo'=>User::where('role','cajero')->where('status','activo')->exists()];
        return view('admin.restaurante.puesta-marcha',compact('checks','pendientes'));
    }
    public function precio(Request $request, Receta $receta)
    {
        $receta->update($request->validate(['precio_platillo'=>'required|numeric|gt:0|max:999999.99','porciones'=>'required|integer|min:1|max:10000']));
        return back()->with('success','Precio y rendimiento guardados.');
    }
}
