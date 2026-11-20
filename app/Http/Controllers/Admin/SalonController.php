<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ajuste;
use App\Models\Comanda;
use App\Models\EventoOperacion;
use App\Models\Mesa;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SalonController extends Controller
{
    public function index()
    {
        return view('admin.restaurante.salon', ['reservasActuales' => DB::table('reservas')->where('estado', 'confirmada')->where('inicio', '<=', now())->where('fin', '>', now())->pluck('mesa_id'), 'zonas' => DB::table('zonas')->get(), 'mesas' => Mesa::where('activa', true)->get(), 'reservas' => DB::table('reservas')->orderByDesc('inicio')->limit(100)->get(), 'espera' => DB::table('lista_espera')->where('estado', 'esperando')->get(), 'cuentas' => Comanda::abiertas()->get()]);
    }

    private function capitan()
    {
        abort_unless(auth()->user()->isPrivileged() || auth()->user()->hasRole('capitan'), 403);
    }

    public function zona(Request $r)
    {
        $this->capitan();
        $d = $r->validate(['nombre' => 'required|string|max:100|unique:zonas,nombre']);
        DB::table('zonas')->insert($d + ['created_at' => now(), 'updated_at' => now()]);

        return back()->with('success', 'Zona creada.');
    }

    public function mesa(Request $r, Mesa $mesa)
    {
        $this->capitan();
        $d = $r->validate(['zona_id' => 'nullable|exists:zonas,id', 'pos_x' => 'required|integer|min:1|max:8', 'pos_y' => 'required|integer|min:1|max:20', 'servicio' => 'required|in:disponible,limpieza']);
        $mesa->update($d);

        return back()->with('success', 'Plano y estado actualizados.');
    }

    public function limpiar(Mesa $mesa)
    {
        DB::transaction(function () use ($mesa) {
            $mesa = Mesa::lockForUpdate()->findOrFail($mesa->id);
            abort_if(Comanda::abiertas()->where('mesa_id', $mesa->id)->exists(), 422, 'La mesa está ocupada.');
            abort_unless($mesa->servicio === 'limpieza', 422, 'La mesa no está pendiente de limpieza.');
            $mesa->update(['servicio' => 'disponible']);
            EventoOperacion::create(['user_id' => auth()->id(), 'accion' => 'mesa_limpia', 'detalle' => 'Mesa #'.$mesa->id]);
        });
        return back()->with('success', 'Mesa limpia y disponible.');
    }

    public function reserva(Request $r)
    {
        $d = $r->validate(['cliente_id' => 'nullable|exists:clientes,id', 'mesa_id' => 'required|exists:mesas,id', 'nombre' => 'required|string|max:100', 'telefono' => 'nullable|string|max:40', 'personas' => 'required|integer|min:1|max:100', 'inicio' => 'required|date', 'fin' => 'required|date|after:inicio']);
        $zona = Ajuste::valor('zona_horaria', 'America/Tijuana');
        $d['inicio'] = Carbon::parse($d['inicio'], $zona)->utc();
        $d['fin'] = Carbon::parse($d['fin'], $zona)->utc();
        abort_if($d['inicio']->isPast(), 422, 'La reserva debe ser futura.');
        DB::transaction(function () use ($d) {
            $m = Mesa::lockForUpdate()->findOrFail($d['mesa_id']);
            abort_unless($m->activa && $m->capacidad >= $d['personas'], 422, 'Capacidad no disponible.');
            abort_if(DB::table('reservas')->where('mesa_id', $m->id)->where('estado', 'confirmada')->where('inicio', '<', $d['fin'])->where('fin', '>', $d['inicio'])->exists(), 422, 'Existe una reserva en ese horario.');
            DB::table('reservas')->insert($d + ['estado' => 'confirmada', 'created_at' => now(), 'updated_at' => now()]);
        });

        return back()->with('success', 'Reserva confirmada.');
    }

    public function reservaEstado(Request $r, int $reserva)
    {
        $d = $r->validate(['estado' => 'required|in:sentada,cancelada,no_asistio']);
        DB::transaction(function () use ($reserva, $d) {
            $a = DB::table('reservas')->where('id', $reserva)->first();
            abort_unless($a, 404);
            $m = Mesa::lockForUpdate()->findOrFail($a->mesa_id);
            $a = DB::table('reservas')->where('id', $reserva)->lockForUpdate()->first();
            abort_unless($a->estado === 'confirmada', 422);
            if ($d['estado'] === 'sentada') {
                abort_if($m->servicio === 'limpieza' || Comanda::abiertas()->where('mesa_id', $m->id)->exists(), 422, 'Mesa no disponible.');
            }DB::table('reservas')->where('id', $reserva)->update($d + ['updated_at' => now()]);
        });

        return back()->with('success', 'Reserva actualizada.');
    }

    public function espera(Request $r)
    {
        $d = $r->validate(['nombre' => 'required|string|max:100', 'personas' => 'required|integer|min:1|max:100']);
        DB::table('lista_espera')->insert($d + ['created_at' => now(), 'updated_at' => now()]);

        return back()->with('success', 'Grupo en lista de espera.');
    }

    public function atender(Request $r, int $espera)
    {
        $d = $r->validate(['mesa_id' => 'required|exists:mesas,id']);
        DB::transaction(function () use ($d, $espera) {
            $m = Mesa::lockForUpdate()->findOrFail($d['mesa_id']);
            $e = DB::table('lista_espera')->where('id', $espera)->lockForUpdate()->first();
            abort_unless($e, 404);
            abort_unless($e->estado === 'esperando' && $m->activa && $m->servicio === 'disponible' && $m->capacidad >= $e->personas && ! Comanda::abiertas()->where('mesa_id', $m->id)->exists(), 422, 'Mesa no disponible para este grupo.');
            abort_if(DB::table('reservas')->where('mesa_id', $m->id)->where('estado', 'confirmada')->where('inicio', '<=', now())->where('fin', '>', now())->exists(), 422, 'Mesa reservada.');
            DB::table('lista_espera')->where('id', $espera)->update($d + ['estado' => 'atendida', 'updated_at' => now()]);
        });

        return redirect()->route('admin.comandas.create', ['mesa_id' => $d['mesa_id']]);
    }

    public function mover(Request $r, Comanda $comanda)
    {
        $this->capitan();
        $d = $r->validate(['mesa_id' => 'required|exists:mesas,id']);
        DB::transaction(function () use ($d, $comanda) {
            $ids = array_filter([$comanda->mesa_id, $d['mesa_id']]);
            Mesa::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
            $c = Comanda::lockForUpdate()->findOrFail($comanda->id);
            $m = Mesa::findOrFail($d['mesa_id']);
            abort_if($c->cerrada_at || $c->estado === 'cancelada' || ! $m->activa || $m->servicio !== 'disponible' || $m->capacidad < $c->comensales, 422, 'Traslado no permitido.');
            abort_if(Comanda::abiertas()->where('mesa_id', $m->id)->where('id', '!=', $c->id)->exists(), 422, 'Mesa ocupada.');
            abort_if(DB::table('reservas')->where('mesa_id', $m->id)->where('estado', 'confirmada')->where('inicio', '<=', now())->where('fin', '>', now())->exists(), 422, 'Mesa reservada.');
            $anterior = $c->mesa_id;
            $c->update(['mesa_id' => $m->id, 'mesa' => $m->nombre]);
            if ($anterior && $anterior != $m->id && ! Comanda::abiertas()->where('mesa_id', $anterior)->exists()) {
                Mesa::whereKey($anterior)->update(['servicio' => 'limpieza']);
            }EventoOperacion::create(['user_id' => auth()->id(), 'comanda_id' => $c->id, 'accion' => 'mesa_trasladada', 'detalle' => (string) $m->id]);
        });

        return back()->with('success','Cuenta trasladada.');
    }
}
