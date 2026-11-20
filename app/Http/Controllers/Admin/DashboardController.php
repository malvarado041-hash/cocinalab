<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ajuste;
use App\Models\AlmacenProducto;
use App\Models\Cobro;
use App\Models\Comanda;
use App\Models\ComandaItem;
use App\Models\LoteInventario;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $zona = Ajuste::valor('zona_horaria', 'America/Tijuana');
        $inicio = Carbon::now($zona)->startOfDay()->utc();
        $fin = Carbon::now($zona)->endOfDay()->utc();
        $cobros = Cobro::whereBetween('created_at', [$inicio, $fin]);
        $stats = ['Ventas cobradas hoy' => '$'.number_format(((clone $cobros)->sum('importe') - (clone $cobros)->sum('propina') - DB::table('devoluciones_caja')->whereBetween('created_at', [$inicio, $fin])->get()->sum(fn ($d) => $d->importe - $d->propina)), 2), 'Cuentas cobradas hoy' => (clone $cobros)->distinct()->count('comanda_id'), 'Mesas ocupadas' => Comanda::abiertas()->whereNotNull('mesa_id')->distinct()->count('mesa_id'), 'Platillos en cocina' => ComandaItem::whereIn('estado', ['pendiente', 'en_preparacion'])->whereHas('comanda', fn ($q) => $q->where('estado', 'en_cocina'))->count(), 'Productos bajo mínimo' => AlmacenProducto::bajoStock()->count(), 'Lotes por vencer (7 días)' => LoteInventario::where('disponible', '>', 0)->whereBetween('caducidad', [Ajuste::hoy(), Carbon::parse(Ajuste::hoy())->addDays(7)->toDateString()])->count()];

        return view('admin.dashboard', compact('stats', 'zona'));
    }
}
