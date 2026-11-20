@extends('admin.layout')
@section('title','Puesta en marcha')
@section('header-title','Puesta en marcha')
@section('content')
<div class="module-grid">
<section class="module-card"><h3>Preparar el restaurante</h3>
@foreach($checks as $titulo=>$listo)<p>{{ $listo ? '✓' : 'Pendiente:' }} {{ $titulo }}</p>@endforeach
<div class="module-actions"><a class="btn-secondary" href="{{ route('admin.configuracion.index') }}">Datos del restaurante</a><a class="btn-secondary" href="{{ route('admin.mesas.index') }}">Mesas</a><a class="btn-secondary" href="{{ route('admin.movimientos.index') }}">Inventario inicial</a><a class="btn-secondary" href="{{ route('admin.users.index') }}">Personal y roles</a></div></section>
<section class="module-card"><h3>Precios y recetas pendientes</h3><p>Define precios reales y completa cantidades y unidades antes del primer servicio.</p>
@forelse($pendientes as $r)<form class="module-card" method="POST" action="{{ route('admin.puesta-marcha.precio',$r) }}">@csrf @method('PUT')<h4>{{ $r->Nombre }}</h4>
@include('admin.partials.campo',['name'=>'precio_platillo','label'=>'Precio de venta por porción','type'=>'number','step'=>'0.01','min'=>'0.01','value'=>$r->precio_platillo])
@include('admin.partials.campo',['name'=>'porciones','label'=>'Porciones que rinde','type'=>'number','min'=>1,'value'=>$r->porciones])
<div class="module-actions"><button class="btn-primary">Guardar</button><a class="btn-secondary" href="{{ route('admin.recetas.edit',$r) }}">Completar ingredientes y unidades</a></div></form>@empty<p>El menú está listo.</p>@endforelse{{ $pendientes->links() }}</section></div>
@endsection
