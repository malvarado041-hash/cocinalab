<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ajuste;
use App\Models\EventoOperacion;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MantenimientoController extends Controller
{
    private function encargado()
    {
        abort_unless(auth()->user()->isPrivileged() || auth()->user()->hasRole('capitan'), 403);
    }

    public function misTareas()
    {
        $registros = DB::table('tarea_registros as r')
            ->join('tareas_operacion as t', 't.id', '=', 'r.tarea_id')
            ->where('t.responsable_id', auth()->id())
            ->select('r.*', 't.nombre', 't.area')->orderByDesc('r.fecha')->limit(100)->get();
        return view('admin.restaurante.mis-tareas', compact('registros'));
    }

    public function index()
    {
        return view('admin.restaurante.mantenimiento', ['equipos' => DB::table('equipos')->get(), 'usuarios' => User::where('status', 'activo')->get(), 'tareas' => DB::table('tareas_operacion')->get(), 'registros' => DB::table('tarea_registros as r')->join('tareas_operacion as t', 't.id', '=', 'r.tarea_id')->select('r.*', 't.nombre', 't.area', 't.responsable_id')->orderByDesc('r.fecha')->limit(200)->get(), 'lecturas' => DB::table('lecturas_temperatura')->latest('id')->limit(50)->get(), 'incidencias' => DB::table('incidencias_mantenimiento')->latest('id')->limit(100)->get()]);
    }

    public function equipo(Request $r)
    {
        $this->encargado();
        $d = $r->validate(['nombre' => 'required|string|max:100', 'area' => 'required|string|max:100', 'temperatura_min' => 'nullable|numeric|between:-200,500', 'temperatura_max' => 'nullable|numeric|between:-200,500|gte:temperatura_min']);
        DB::table('equipos')->insert($d + ['created_at' => now(), 'updated_at' => now()]);

        return back()->with('success', 'Equipo registrado.');
    }

    public function estado(Request $r, int $equipo)
    {
        $this->encargado();
        $d = $r->validate(['estado' => 'required|in:operativo,mantenimiento,fuera_servicio', 'nota_estado' => 'required|string|min:5|max:255']);
        $n = DB::table('equipos')->where('id', $equipo)->update($d + ['updated_at' => now()]);
        abort_unless($n, 404);
        EventoOperacion::create(['user_id' => auth()->id(), 'accion' => 'equipo_actualizado', 'detalle' => 'Equipo #'.$equipo.' '.$d['estado'].' '.$d['nota_estado']]);

        return back()->with('success', 'Estado del equipo actualizado.');
    }

    public function tarea(Request $r)
    {
        $this->encargado();
        $d = $r->validate(['nombre' => 'required|string|max:100', 'tipo' => 'required|in:apertura,cierre,limpieza', 'area' => 'required|string|max:100', 'responsable_id' => 'required|exists:users,id', 'frecuencia' => 'required|in:diaria,semanal', 'dia_semana' => 'required|integer|min:1|max:7']);
        User::where('status', 'activo')->findOrFail($d['responsable_id']);
        DB::table('tareas_operacion')->insert($d + ['created_at' => now(), 'updated_at' => now()]);

        return back()->with('success', 'Lista de tareas configurada.');
    }

    public function generar(Request $r)
    {
        $this->encargado();
        $d = $r->validate(['fecha' => 'required|date']);
        $dia = Carbon::parse($d['fecha'])->dayOfWeekIso;
        foreach (DB::table('tareas_operacion')->get() as $t) {
            if ($t->frecuencia === 'semanal' && $t->dia_semana !== $dia) {
                continue;
            }DB::table('tarea_registros')->insertOrIgnore(['tarea_id' => $t->id, 'fecha' => $d['fecha'], 'created_at' => now(), 'updated_at' => now()]);
        }

return back()->with('success', 'Lista del día generada sin duplicados.');
    }

    public function completar(Request $r, int $registro)
    {
        $d = $r->validate(['observaciones' => 'required|string|min:5|max:2000']);
        DB::transaction(function () use ($d, $registro) {
            $a = DB::table('tarea_registros')->where('id', $registro)->lockForUpdate()->first();
            abort_unless($a, 404);
            $t = DB::table('tareas_operacion')->where('id', $a->tarea_id)->first();
            abort_unless(auth()->user()->isPrivileged() || auth()->user()->hasRole('capitan') || $t->responsable_id === auth()->id(), 403);
            abort_unless($a->estado === 'pendiente', 422, 'Tarea ya realizada.');
            abort_if($a->fecha > Ajuste::hoy(), 422, 'La tarea es de un día futuro.');
            DB::table('tarea_registros')->where('id', $registro)->update($d + ['estado' => 'realizada', 'realizada_por' => auth()->id(), 'updated_at' => now()]);
        });

        return back()->with('success', 'Tarea realizada; pendiente de verificación.');
    }

    public function verificar(int $registro)
    {
        $this->encargado();
        $n = DB::table('tarea_registros')->where('id', $registro)->where('estado', 'realizada')->update(['estado' => 'verificada', 'verificada_por' => auth()->id(), 'updated_at' => now()]);
        abort_unless($n, 422);

        return back()->with('success', 'Tarea verificada.');
    }

    public function temperatura(Request $r)
    {
        $d = $r->validate(['equipo_id' => 'required|exists:equipos,id', 'temperatura' => 'required|numeric|between:-200,500']);
        DB::transaction(function () use ($d) {
            $e = DB::table('equipos')->where('id', $d['equipo_id'])->lockForUpdate()->first();
            $fuera = ($e->temperatura_min !== null && $d['temperatura'] < $e->temperatura_min) || ($e->temperatura_max !== null && $d['temperatura'] > $e->temperatura_max);
            DB::table('lecturas_temperatura')->insert($d + ['user_id' => auth()->id(), 'fuera_rango' => $fuera, 'created_at' => now(), 'updated_at' => now()]);
            if ($fuera) {
                DB::table('incidencias_mantenimiento')->insert(['equipo_id' => $e->id, 'user_id' => auth()->id(), 'detalle' => 'Temperatura fuera de rango: '.$d['temperatura'], 'prioridad' => 'alta', 'created_at' => now(), 'updated_at' => now()]);
            }
        });

        return back()->with('success', 'Lectura registrada. Revisa las incidencias por valores fuera de rango.');
    }

    public function incidencia(Request $r)
    {
        $d = $r->validate(['equipo_id' => 'required|exists:equipos,id', 'detalle' => 'required|string|min:5|max:255', 'prioridad' => 'required|in:media,alta', 'programada_para' => 'nullable|date']);
        DB::table('incidencias_mantenimiento')->insert($d + ['user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);

        return back()->with('success', 'Incidencia o mantenimiento programado registrado.');
    }

    public function resolver(Request $r, int $incidencia)
    {
        $this->encargado();
        $d = $r->validate(['estado' => 'required|in:en_proceso,resuelta', 'resolucion' => 'required|string|min:5|max:255']);
        $n = DB::table('incidencias_mantenimiento')->where('id', $incidencia)->where('estado', '!=', 'resuelta')->update($d + ['updated_at' => now()]);
        abort_unless($n,422);

        return back()->with('success','Seguimiento de mantenimiento actualizado.');
    }
}
