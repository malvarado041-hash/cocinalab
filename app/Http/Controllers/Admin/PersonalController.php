<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ajuste;
use App\Models\Caja;
use App\Models\Cobro;
use App\Models\User;
use App\Services\CajaService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PersonalController extends Controller
{
    private function admin()
    {
        abort_unless(auth()->user()->isPrivileged(), 403);
    }

    private function encargado()
    {
        abort_unless(auth()->user()->isPrivileged() || auth()->user()->hasRole('capitan'), 403);
    }

    public function disponible(Caja $c): float
    {
        $ids = Cobro::where('caja_id', $c->id)->pluck('comanda_id');

        return round(Cobro::where('caja_id', $c->id)->sum('propina') - DB::table('devoluciones_caja')->whereIn('comanda_id', $ids)->sum('propina') - DB::table('repartos_propinas')->where('caja_origen_id', $c->id)->sum('importe'), 2);
    }

    public function index()
    {
        $admin = auth()->user()->isPrivileged() || auth()->user()->hasRole('capitan');
        $turnos = DB::table('turnos_personal')->when(! $admin, fn ($q) => $q->where('user_id', auth()->id()))->orderByDesc('inicio')->limit(100)->get();
        $asistencias = DB::table('asistencias')->when(! $admin, fn ($q) => $q->where('user_id', auth()->id()))->latest('id')->limit(100)->get();
        $cajas = auth()->user()->isPrivileged() ? Caja::whereNotNull('cerrada_at')->latest('id')->limit(30)->get() : collect();

        return view('admin.restaurante.personal', compact('admin', 'turnos', 'asistencias', 'cajas') + ['usuarios' => $admin ? User::where('status', 'activo')->get() : collect([auth()->user()]), 'incidencias' => DB::table('incidencias_personal')->when(! $admin, fn ($q) => $q->where('user_id', auth()->id()))->latest('id')->limit(50)->get(), 'repartos' => DB::table('repartos_propinas')->when(! auth()->user()->isPrivileged(), fn ($q) => $q->where('user_id', auth()->id()))->latest('id')->limit(50)->get(), 'servicio' => $this]);
    }

    public function turno(Request $r)
    {
        $this->encargado();
        $d = $r->validate(['user_id' => 'required|exists:users,id', 'area' => 'required|string|max:100', 'inicio' => 'required|date', 'fin' => 'required|date|after:inicio']);
        $z = Ajuste::valor('zona_horaria', 'America/Tijuana');
        $d['inicio'] = Carbon::parse($d['inicio'], $z)->utc();
        $d['fin'] = Carbon::parse($d['fin'], $z)->utc();
        DB::transaction(function () use ($d) {
            $u = User::lockForUpdate()->findOrFail($d['user_id']);
            abort_unless($u->isActive(), 422);
            abort_if(DB::table('turnos_personal')->where('user_id', $u->id)->where('estado', 'asignado')->where('inicio', '<', $d['fin'])->where('fin', '>', $d['inicio'])->exists(), 422, 'El empleado ya tiene un turno en ese horario.');
            DB::table('turnos_personal')->insert($d + ['created_at' => now(), 'updated_at' => now()]);
        });

        return back()->with('success', 'Turno asignado.');
    }

    public function cancelar(Request $r, int $turno)
    {
        $this->encargado();
        $d = $r->validate(['motivo' => 'required|string|min:5|max:255']);
        $n = DB::table('turnos_personal')->where('id', $turno)->where('estado', 'asignado')->update($d + ['estado' => 'cancelado', 'updated_at' => now()]);
        abort_unless($n, 422);

        return back()->with('success', 'Turno cancelado; registra el reemplazo si corresponde.');
    }

    public function marcar(Request $r)
    {
        $d = $r->validate(['accion' => 'required|in:entrada,salida']);
        DB::transaction(function () use ($d) {
            User::lockForUpdate()->findOrFail(auth()->id());
            $a = DB::table('asistencias')->where('user_id', auth()->id())->whereNull('salida')->lockForUpdate()->first();
            if ($d['accion'] === 'entrada') {
                abort_if($a, 422, 'Ya registraste entrada.');
                DB::table('asistencias')->insert(['user_id' => auth()->id(), 'entrada' => now(), 'created_at' => now(), 'updated_at' => now()]);
            } else {
                abort_unless($a, 422, 'No hay entrada abierta.');
                DB::table('asistencias')->where('id', $a->id)->update(['salida' => now(), 'updated_at' => now()]);
            }
        });

        return back()->with('success', 'Asistencia registrada.');
    }

    public function incidencia(Request $r)
    {
        $this->encargado();
        $d = $r->validate(['user_id' => 'required|exists:users,id', 'fecha' => 'required|date', 'tipo' => 'required|in:permiso,ausencia,cambio_turno', 'detalle' => 'required|string|min:5|max:255']);
        User::findOrFail($d['user_id']);
        DB::table('incidencias_personal')->insert($d + ['registrada_por' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);

        return back()->with('success', 'Incidencia registrada.');
    }

    public function propina(Request $r)
    {
        $this->admin();
        $d = $r->validate(['caja_origen_id' => 'required|exists:cajas,id', 'user_id' => 'required|exists:users,id', 'importe' => 'required|numeric|gt:0|max:999999', 'referencia' => 'required|string|max:100|unique:movimientos_caja,referencia']);
        DB::transaction(function () use ($d) {
            User::whereKey($d['user_id'])->where('status', 'activo')->firstOrFail();
            $destino = Caja::where('user_id', auth()->id())->whereNull('cerrada_at')->firstOrFail();
            $cajas = Caja::whereIn('id', [$d['caja_origen_id'], $destino->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $origen = $cajas[$d['caja_origen_id']];
            $actual = $cajas[$destino->id];
            abort_unless($origen->cerrada_at && ! $actual->cerrada_at, 422, 'Selecciona una caja origen cerrada y una caja de pago abierta.');
            abort_if($d['importe'] > $this->disponible($origen) || $d['importe'] > app(CajaService::class)->esperado($actual), 422, 'Propinas pendientes o efectivo insuficientes.');
            $m = DB::table('movimientos_caja')->insertGetId(['caja_id' => $actual->id, 'user_id' => auth()->id(), 'tipo' => 'propina', 'importe' => $d['importe'], 'motivo' => 'Entrega de propina a empleado #'.$d['user_id'], 'referencia' => $d['referencia'], 'created_at' => now(), 'updated_at' => now()]);
            DB::table('repartos_propinas')->insert(['caja_origen_id' => $origen->id, 'user_id' => $d['user_id'], 'movimiento_id' => $m, 'importe' => $d['importe'], 'created_at' => now(), 'updated_at' => now()]);
        });

        return back()->with('success','Entrega de propina registrada y descontada de caja.');
    }
}
