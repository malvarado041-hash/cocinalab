@extends('admin.layout')
@section('title','Mis tareas')
@section('header-title','Mis tareas')
@section('content')
<div class="module-grid">
@forelse($registros as $r)
<section class="module-card"><h3>{{ $r->nombre }}</h3><p>{{ $r->area }} · {{ $r->fecha }} · {{ $r->estado }}</p><p>{{ $r->observaciones }}</p>
@if($r->estado === 'pendiente' && $r->fecha <= \App\Models\Ajuste::hoy())
<form method="POST" action="{{ route('admin.tareas.completar',$r->id) }}">@csrf @method('PUT')
@include('admin.partials.campo',['name'=>'observaciones','label'=>'Trabajo realizado','type'=>'textarea'])
<button class="btn-primary">Completar tarea</button></form>
@endif</section>
@empty<p>No tienes tareas asignadas.</p>@endforelse
</div>
@endsection
