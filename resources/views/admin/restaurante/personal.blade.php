@extends('admin.layout')
@section('title','Personal y turnos')
@section('header-title','Personal y turnos')
@section('content')
<div class="module-grid"><form class="module-card" method="POST" action="{{ route('admin.personal.marcar') }}">@csrf <h3>Mi asistencia</h3>@include('admin.partials.campo',['name'=>'accion','label'=>'Registrar','type'=>'select','options'=>['entrada'=>'Entrada','salida'=>'Salida']])
<button class="btn-primary">Registrar asistencia</button></form>
@if($admin)<form class="module-card" method="POST" action="{{ route('admin.personal.turno') }}">@csrf <h3>Asignar turno y área</h3>@include('admin.partials.campo',['name'=>'user_id','label'=>'Empleado','type'=>'select','options'=>$usuarios->pluck('name','id')])
@include('admin.partials.campo',['name'=>'area','label'=>'Área de trabajo','type'=>'text'])
@include('admin.partials.campo',['name'=>'inicio','label'=>'Inicio (hora local)','type'=>'datetime-local'])
@include('admin.partials.campo',['name'=>'fin','label'=>'Fin (hora local)','type'=>'datetime-local'])
<button class="btn-primary">Guardar</button></form>
<form class="module-card" method="POST" action="{{ route('admin.personal.incidencia') }}">@csrf <h3>Permisos y cambios</h3>@include('admin.partials.campo',['name'=>'user_id','label'=>'Empleado','type'=>'select','options'=>$usuarios->pluck('name','id')])
@include('admin.partials.campo',['name'=>'fecha','label'=>'Fecha','type'=>'date'])
@include('admin.partials.campo',['name'=>'tipo','label'=>'Tipo','type'=>'select','options'=>['permiso'=>'Permiso','ausencia'=>'Ausencia','cambio_turno'=>'Cambio de turno']])
@include('admin.partials.campo',['name'=>'detalle','label'=>'Detalle','type'=>'text'])
<button class="btn-primary">Guardar</button></form>
@if(auth()->user()->isPrivileged())<form class="module-card" method="POST" action="{{ route('admin.personal.propina') }}">@csrf <h3>Entregar propinas en efectivo</h3>@include('admin.partials.campo',['name'=>'caja_origen_id','label'=>'Caja cerrada de origen','type'=>'select','options'=>$cajas->mapWithKeys(fn($c)=>[$c->id=>'Caja #'.$c->id.' · pendiente $'.$servicio->disponible($c)])])
@include('admin.partials.campo',['name'=>'user_id','label'=>'Empleado','type'=>'select','options'=>$usuarios->pluck('name','id')])
@include('admin.partials.campo',['name'=>'importe','label'=>'Importe entregado','type'=>'number','step'=>'0.01','min'=>'0.01'])
@include('admin.partials.campo',['name'=>'referencia','label'=>'Referencia única','type'=>'text'])
<button class="btn-primary">Registrar entrega</button></form>
@endif @endif</div><section class="module-card"><h3>Turnos</h3>@foreach($turnos as $t)<p>{{ $usuarios->firstWhere("id",$t->user_id)?->name }} · {{ $t->area }} · {{ \App\Models\Ajuste::fecha($t->inicio) }} — {{ \App\Models\Ajuste::fecha($t->fin) }} · {{ $t->estado }} · {{ $t->motivo }}</p>@if($admin && $t->estado==="asignado")<form class="module-card" method="POST" action="{{ route('admin.personal.cancelar',$t->id) }}">@csrf @method('PUT')@include('admin.partials.campo',['name'=>'motivo','label'=>'Motivo del cambio','type'=>'text'])
<button class="btn-primary">Cancelar turno</button></form>
@endif @endforeach</section><section class="module-card"><h3>Asistencias</h3>@foreach($asistencias as $a)<p>{{ $usuarios->firstWhere("id",$a->user_id)?->name }} · {{ \App\Models\Ajuste::fecha($a->entrada) }} → {{ \App\Models\Ajuste::fecha($a->salida) }}</p>@endforeach<h3>Incidencias</h3>@foreach($incidencias as $i)<p>{{ $i->fecha }} · {{ $i->tipo }} · {{ $i->detalle }}</p>@endforeach<h3>Propinas entregadas</h3>@foreach($repartos as $r)<p>Empleado #{{ $r->user_id }} · caja #{{ $r->caja_origen_id }} · ${{ $r->importe }}</p>@endforeach</section>
@endsection
