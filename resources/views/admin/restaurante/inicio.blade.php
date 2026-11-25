@extends('admin.layout')
@section('title','Mi operación')
@section('header-title','Mi operación')
@section('content')
<p>{{ auth()->user()->name }} · {{ auth()->user()->role }}</p>
<div class="module-grid"><section class="module-card"><h3>Mis pendientes</h3><p>{{ $pendientes }} tareas pendientes.</p><a class="btn-secondary" href="{{ route('admin.tareas.index') }}">Mis tareas</a><a class="btn-secondary" href="{{ route('admin.personal.index') }}">Mi asistencia y turnos</a></section>
@if(in_array(auth()->user()->role, ['mesero', 'cajero'], true))<section class="module-card"><h3>Mis mesas y pedidos</h3>@forelse($cuentas as $c)<p><a href="{{ route('admin.comandas.show',$c) }}">{{ $c->mesa }} · {{ $c->estado }}</a></p>@empty<p>Sin cuentas abiertas.</p>@endforelse
<a class="btn-primary" href="{{ route('admin.mesas.index') }}">Abrir mesa</a><a class="btn-secondary" href="{{ route('admin.comandas.index') }}">Consultar pedidos</a></section>@endif
<section class="module-card"><h3>Mis áreas</h3>@foreach(config('restaurante.areas') as $area)@if(auth()->user()->isPrivileged() || in_array(auth()->user()->role,$area['roles'],true))<p><a href="{{ route($area['ruta']) }}">{{ $area['titulo'] }}</a></p>@endif @endforeach</section></div>
@endsection
