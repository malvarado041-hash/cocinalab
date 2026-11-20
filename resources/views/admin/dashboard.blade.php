@extends('admin.layout')
@section('title','Operación de hoy')
@section('header-title','Operación de hoy')
@section('content')
<p class="mb-4">Indicadores del día · {{ $zona }}</p>
<div class="module-grid">@foreach($stats as $titulo=>$valor)<section class="module-card"><h3>{{ $titulo }}</h3><strong class="text-3xl">{{ $valor }}</strong></section>@endforeach</div>
<div class="module-actions"><a class="btn-primary" href="{{ route('admin.gerencia.index') }}">Gerencia y resultados</a><a class="btn-primary" href="{{ route('admin.mesas.index') }}">Servicio</a><a class="btn-secondary" href="{{ route('admin.cocina.index') }}">Cocina</a><a class="btn-secondary" href="{{ route('admin.reportes.ventas') }}">Ventas y costos</a><a class="btn-secondary" href="{{ route('admin.puesta-marcha') }}">Puesta en marcha</a></div>
<h3>Pendientes por área</h3><div class="module-grid">@foreach($pendientes as $p)<section class="module-card"><h3>{{ $p['titulo'] }}</h3><p>{{ $p['total'] }}</p><a class="btn-secondary" href="{{ route($p['ruta']) }}">Revisar pendientes</a></section>@endforeach</div>
@endsection
