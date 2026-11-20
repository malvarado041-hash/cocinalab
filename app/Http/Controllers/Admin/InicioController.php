<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Comanda;
use Illuminate\Support\Facades\DB;
class InicioController extends Controller {
    public function index() {
        $cuentas = auth()->user()->hasRole('mesero') ? Comanda::abiertas()->where('mesero_id', auth()->id())->get() : collect();
        $pendientes = DB::table('tarea_registros as r')->join('tareas_operacion as t', 't.id', '=', 'r.tarea_id')->where('t.responsable_id', auth()->id())->where('r.estado','pendiente')->count();
        return view('admin.restaurante.inicio', compact('cuentas','pendientes'));
    }
}
