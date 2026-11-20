@extends('admin.layout')
@section('title','Salón y reservas')
@section('header-title','Salón y reservas')
@section('content')
<p>Reservas en la zona horaria del restaurante. Abre la cuenta al sentar al grupo.</p><div class="module-grid"><form class="module-card" method="POST" action="{{ route('admin.salon.reserva') }}">@csrf <h3>Nueva reserva</h3>
@include('admin.partials.campo',['name'=>'cliente_id','label'=>'Cliente registrado (opcional)','type'=>'select','options'=>[''=>'Sin vincular']+\Illuminate\Support\Facades\DB::table('clientes')->pluck('nombre','id')->all(),'required'=>false])
@include('admin.partials.campo',['name'=>'mesa_id','label'=>'Mesa','type'=>'select','options'=>$mesas->pluck('nombre','id')])
@include('admin.partials.campo',['name'=>'nombre','label'=>'Nombre','type'=>'text'])
@include('admin.partials.campo',['name'=>'telefono','label'=>'Teléfono','type'=>'text','required'=>false])
@include('admin.partials.campo',['name'=>'personas','label'=>'Personas','type'=>'number','min'=>1])
@include('admin.partials.campo',['name'=>'inicio','label'=>'Desde','type'=>'datetime-local'])
@include('admin.partials.campo',['name'=>'fin','label'=>'Hasta','type'=>'datetime-local'])
<button class="btn-primary">Reservar</button></form>
<form class="module-card" method="POST" action="{{ route('admin.salon.espera') }}">@csrf <h3>Lista de espera</h3>@include('admin.partials.campo',['name'=>'nombre','label'=>'Nombre del grupo','type'=>'text'])
@include('admin.partials.campo',['name'=>'personas','label'=>'Personas','type'=>'number','min'=>1])
<button class="btn-primary">Agregar a espera</button></form>
@if(auth()->user()->isPrivileged() || auth()->user()->hasRole('capitan'))<form class="module-card" method="POST" action="{{ route('admin.salon.zona') }}">@csrf <h3>Nueva zona</h3>@include('admin.partials.campo',['name'=>'nombre','label'=>'Zona','type'=>'text'])
<button class="btn-primary">Guardar</button></form>
@endif</div>@foreach($zonas as $z)<section class="module-card"><h3>Plano: {{ $z->nombre }}</h3><div style="display:grid;grid-template-columns:repeat(8,minmax(65px,1fr));gap:8px;overflow:auto;max-width:100%">@foreach($mesas->where("zona_id",$z->id) as $m)@php
$ocupada = $cuentas->where('mesa_id',$m->id)->isNotEmpty();
$reservada = $reservasActuales->contains($m->id);
$disponible = !$ocupada && !$reservada && $m->servicio === 'disponible';
@endphp
@if($disponible)<a class="btn-secondary" style="grid-column:{{ $m->pos_x }};grid-row:{{ $m->pos_y }}" href="{{ route('admin.comandas.create',['mesa_id'=>$m->id]) }}">{{ $m->nombre }} · Disponible</a>
@else<span class="btn-secondary" style="grid-column:{{ $m->pos_x }};grid-row:{{ $m->pos_y }}">{{ $m->nombre }} · {{ $ocupada ? 'Ocupada' : ($reservada ? 'Reservada' : 'Pendiente de limpieza') }}</span>@endif @endforeach</div></section>@endforeach<div class="module-grid">@foreach($mesas as $m)@if(auth()->user()->isPrivileged() || auth()->user()->hasRole('capitan'))<form class="module-card" method="POST" action="{{ route('admin.salon.mesa',$m) }}">@csrf @method('PUT')<h3>{{ $m->nombre }} · {{ $cuentas->where("mesa_id",$m->id)->isNotEmpty()?"Ocupada":$m->servicio }}</h3>@include('admin.partials.campo',['name'=>'zona_id','label'=>'Zona','type'=>'select','options'=>[''=>'Sin zona']+$zonas->pluck('nombre','id')->all(),'value'=>$m->zona_id,'required'=>false])
@include('admin.partials.campo',['name'=>'pos_x','label'=>'Columna del plano','type'=>'number','min'=>1,'max'=>8,'value'=>$m->pos_x])
@include('admin.partials.campo',['name'=>'pos_y','label'=>'Fila del plano','type'=>'number','min'=>1,'max'=>20,'value'=>$m->pos_y])
@include('admin.partials.campo',['name'=>'servicio','label'=>'Estado de servicio','type'=>'select','options'=>['disponible'=>'Disponible','limpieza'=>'Pendiente de limpieza'],'value'=>$m->servicio])
<button class="btn-primary">Guardar</button></form>
@else<section class="module-card"><h3>{{ $m->nombre }} · {{ $m->servicio }}</h3>@if($m->servicio === "limpieza")<form method="POST" action="{{ route('admin.salon.limpiar',$m) }}">@csrf @method('PUT')<button class="btn-primary">Confirmar mesa limpia</button></form>@endif</section>@endif @endforeach</div><section class="module-card"><h3>Reservas</h3>@forelse($reservas as $r)<p>{{ $r->nombre }} · mesa #{{ $r->mesa_id }} · {{ \App\Models\Ajuste::fecha($r->inicio) }} — {{ \App\Models\Ajuste::fecha($r->fin) }} · {{ $r->estado }}</p>@if($r->estado==="confirmada")<form class="module-card" method="POST" action="{{ route('admin.salon.reserva-estado',$r->id) }}">@csrf @method('PUT')@include('admin.partials.campo',['name'=>'estado','label'=>'Actualizar reserva','type'=>'select','options'=>['sentada'=>'Grupo sentado','cancelada'=>'Cancelada','no_asistio'=>'No asistió']])
<button class="btn-primary">Guardar</button></form>
@endif @empty<p>Sin reservas.</p>@endforelse</section><section class="module-card"><h3>Lista de espera</h3>@foreach($espera as $e)<p>{{ $e->nombre }} · {{ $e->personas }} personas</p><form class="module-card" method="POST" action="{{ route('admin.salon.atender',$e->id) }}">@csrf @method('PUT')@include('admin.partials.campo',['name'=>'mesa_id','label'=>'Mesa para el grupo','type'=>'select','options'=>$mesas->pluck('nombre','id')])
<button class="btn-primary">Sentar grupo</button></form>
@endforeach</section>@if(auth()->user()->isPrivileged() || auth()->user()->hasRole('capitan'))@foreach($cuentas as $c)<form class="module-card" method="POST" action="{{ route('admin.salon.mover',$c) }}">@csrf @method('PUT')<h3>Trasladar cuenta #{{ $c->id }} · {{ $c->mesa }}</h3>@include('admin.partials.campo',['name'=>'mesa_id','label'=>'Mesa destino','type'=>'select','options'=>$mesas->pluck('nombre','id')])
<button class="btn-primary">Trasladar</button></form>
@endforeach @endif
@endsection
