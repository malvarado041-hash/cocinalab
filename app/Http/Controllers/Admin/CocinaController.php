<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comanda;
use App\Models\ComandaItem;
use App\Models\EventoOperacion;
use App\Services\ConsumoInventario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * KDS: pantalla de cocina con los platillos pendientes y en preparación,
 * agrupados por cuenta. El capitán consulta; cocina, admin y sistemas operan.
 */
class CocinaController extends Controller
{
    private function exigirCocina(): void
    {
        $u = Auth::user();

        if (! $u->isPrivileged() && ! $u->hasRole('cocinero') && ! $u->hasRole('capitan')) {
            abort(403, 'No tienes permisos para la pantalla de cocina.');
        }
    }

    private function puedeModificar(): bool
    {
        return Auth::user()->isPrivileged() || Auth::user()->hasRole('cocinero');
    }

    public function index(Request $request)
    {
        $this->exigirCocina();

        $request->validate(['estacion'=>'nullable|in:caliente,fria,barra,postres']);
        $estacion = $request->input('estacion');
        $items = ComandaItem::with(['comanda.mesero', 'receta', 'extraReceta'])
            ->whereIn('estado', ['pendiente', 'en_preparacion'])
            ->whereNotNull('enviada_at')
            ->when($estacion,fn($q)=>$q->where('estacion',$estacion))
            ->whereHas('comanda', fn ($q) => $q->where('estado', 'en_cocina'))
            ->orderBy('created_at')
            ->get()
            ->groupBy('comanda_id');

        $puedeModificar = $this->puedeModificar();

        if($request->boolean('fragmento')) return response()->json(['html'=>view('admin.cocina._pedidos',compact('items', 'puedeModificar'))->render()]);
        return view('admin.cocina.index', compact('items','estacion', 'puedeModificar'));
    }

    /** Avanza pendiente → en preparación → listo y recalcula la cuenta. */
    public function avanzar(Request $request, ComandaItem $item)
    {
        abort_unless($this->puedeModificar(), 403, 'Solo cocina, administración y sistemas pueden modificar los platillos.');
        $data = $request->validate(['estado_actual' => 'required|in:pendiente,en_preparacion']);
        DB::transaction(function () use ($item, $data) {
            $cuenta = Comanda::lockForUpdate()->findOrFail($item->comanda_id);
            $item = ComandaItem::lockForUpdate()->findOrFail($item->id);
            if ($item->estado !== $data['estado_actual']) {
                return;
            }
            abort_unless($item->enviada_at, 422, 'Envía el platillo antes de prepararlo.');
            abort_unless($cuenta->estado === 'en_cocina', 422, 'La cuenta no está en cocina.');
            $item->estado = ComandaItem::SIGUIENTE[$item->estado];
            if ($item->estado === 'listo') {
                app(ConsumoInventario::class)->descontar($item);
                $item->listo_at = now();
            } else {
                $item->iniciado_at = now();
            }
            $item->save();
            EventoOperacion::create(['user_id' => Auth::id(), 'comanda_id' => $cuenta->id, 'item_id' => $item->id, 'accion' => $item->estado]);
            $cuenta->actualizarEstadoDesdeItems();
        });

        return back()->with('success', 'Platillo actualizado.');
    }
}
