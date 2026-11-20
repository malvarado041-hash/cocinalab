@extends('admin.layout')
@section('title','Limpieza y mantenimiento')
@section('header-title','Limpieza y mantenimiento')
@section('content')
<div class="module-grid">@if(auth()->user()->isPrivileged() || auth()->user()->hasRole('capitan'))<form class="module-card" method="POST" action="{{ route('admin.mantenimiento.equipo') }}">@csrf <h3>Registrar equipo</h3><p>Configura los rangos apropiados para cada equipo.</p>@include('admin.partials.campo',['name'=>'nombre','label'=>'Equipo','type'=>'text'])
@include('admin.partials.campo',['name'=>'area','label'=>'Área','type'=>'text'])
@include('admin.partials.campo',['name'=>'temperatura_min','label'=>'Temperatura mínima °C','type'=>'number','step'=>'0.01','required'=>false])
@include('admin.partials.campo',['name'=>'temperatura_max','label'=>'Temperatura máxima °C','type'=>'number','step'=>'0.01','required'=>false])
<button class="btn-primary">Guardar</button></form>
<form class="module-card" method="POST" action="{{ route('admin.mantenimiento.tarea') }}">@csrf <h3>Tarea recurrente</h3>@include('admin.partials.campo',['name'=>'nombre','label'=>'Tarea','type'=>'text'])
@include('admin.partials.campo',['name'=>'tipo','label'=>'Lista','type'=>'select','options'=>['apertura'=>'Apertura','cierre'=>'Cierre','limpieza'=>'Limpieza']])
@include('admin.partials.campo',['name'=>'area','label'=>'Área','type'=>'text'])
@include('admin.partials.campo',['name'=>'responsable_id','label'=>'Responsable','type'=>'select','options'=>$usuarios->pluck('name','id')])
@include('admin.partials.campo',['name'=>'frecuencia','label'=>'Frecuencia','type'=>'select','options'=>['diaria'=>'Diaria','semanal'=>'Semanal']])
@include('admin.partials.campo',['name'=>'dia_semana','label'=>'Día semanal (1 lunes a 7 domingo)','type'=>'number','min'=>1,'max'=>7,'value'=>1])
<button class="btn-primary">Guardar</button></form>
<form class="module-card" method="POST" action="{{ route('admin.mantenimiento.generar') }}">@csrf <h3>Generar lista del día</h3>@include('admin.partials.campo',['name'=>'fecha','label'=>'Fecha','type'=>'date','value'=>\App\Models\Ajuste::hoy()])
<button class="btn-primary">Generar lista</button></form>
@endif<form class="module-card" method="POST" action="{{ route('admin.mantenimiento.temperatura') }}">@csrf <h3>Registrar temperatura</h3>@include('admin.partials.campo',['name'=>'equipo_id','label'=>'Equipo','type'=>'select','options'=>$equipos->pluck('nombre','id')])
@include('admin.partials.campo',['name'=>'temperatura','label'=>'Temperatura °C','type'=>'number','step'=>'0.01'])
<button class="btn-primary">Guardar</button></form>
<form class="module-card" method="POST" action="{{ route('admin.mantenimiento.incidencia') }}">@csrf <h3>Incidencia o mantenimiento previsto</h3>@include('admin.partials.campo',['name'=>'equipo_id','label'=>'Equipo','type'=>'select','options'=>$equipos->pluck('nombre','id')])
@include('admin.partials.campo',['name'=>'detalle','label'=>'Detalle','type'=>'text'])
@include('admin.partials.campo',['name'=>'prioridad','label'=>'Prioridad','type'=>'select','options'=>['media'=>'Media','alta'=>'Alta']])
@include('admin.partials.campo',['name'=>'programada_para','label'=>'Fecha programada','type'=>'date','required'=>false])
<button class="btn-primary">Guardar</button></form>
</div><section class="module-card"><h3>Listas de tareas</h3>@foreach($registros as $a)<p>{{ $a->fecha }} · {{ $a->area }} · {{ $a->nombre }} · {{ $a->estado }} · {{ $a->observaciones }}</p>@if($a->estado==="pendiente" && (auth()->user()->isPrivileged() || auth()->user()->hasRole('capitan') || $a->responsable_id===auth()->id()))<form class="module-card" method="POST" action="{{ route('admin.mantenimiento.completar',$a->id) }}">@csrf @method('PUT')@include('admin.partials.campo',['name'=>'observaciones','label'=>'Evidencia u observaciones','type'=>'textarea'])
<button class="btn-primary">Completar tarea</button></form>
@endif @if($a->estado==="realizada" && (auth()->user()->isPrivileged() || auth()->user()->hasRole('capitan')))<form class="module-card" method="POST" action="{{ route('admin.mantenimiento.verificar',$a->id) }}">@csrf @method('PUT')<button class="btn-primary">Verificar tarea</button></form>
@endif @endforeach</section><div class="module-grid">@foreach($equipos as $equipo)<section class="module-card"><h3>{{ $equipo->nombre }} · {{ $equipo->area }}</h3><p>{{ $equipo->estado }} · {{ $equipo->nota_estado }} · Rango: {{ $equipo->temperatura_min }} — {{ $equipo->temperatura_max }} °C</p>@if(auth()->user()->isPrivileged() || auth()->user()->hasRole('capitan'))<form class="module-card" method="POST" action="{{ route('admin.mantenimiento.estado',$equipo->id) }}">@csrf @method('PUT')@include('admin.partials.campo',['name'=>'estado','label'=>'Estado','type'=>'select','options'=>['operativo'=>'Operativo','mantenimiento'=>'Mantenimiento','fuera_servicio'=>'Fuera de servicio'],'value'=>$equipo->estado])
@include('admin.partials.campo',['name'=>'nota_estado','label'=>'Motivo del cambio','type'=>'text'])
<button class="btn-primary">Guardar</button></form>
@endif</section>@endforeach</div><section class="module-card"><h3>Incidencias</h3>@foreach($incidencias as $a)<p>Equipo #{{ $a->equipo_id }} · {{ $a->detalle }} · {{ $a->prioridad }} · {{ $a->estado }} · Programada {{ $a->programada_para }} · {{ $a->resolucion }}</p>@if($a->estado!=="resuelta" && (auth()->user()->isPrivileged() || auth()->user()->hasRole('capitan')))<form class="module-card" method="POST" action="{{ route('admin.mantenimiento.resolver',$a->id) }}">@csrf @method('PUT')@include('admin.partials.campo',['name'=>'estado','label'=>'Seguimiento','type'=>'select','options'=>['en_proceso'=>'En proceso','resuelta'=>'Resuelta']])
@include('admin.partials.campo',['name'=>'resolucion','label'=>'Trabajo realizado','type'=>'text'])
<button class="btn-primary">Guardar</button></form>
@endif @endforeach<h3>Lecturas recientes</h3>@foreach($lecturas as $l)<p>Equipo #{{ $l->equipo_id }} · {{ $l->temperatura }} °C · {{ $l->fuera_rango?"FUERA DE RANGO":"Registrada" }} · {{ \App\Models\Ajuste::fecha($l->created_at) }}</p>@endforeach</section>
@endsection
