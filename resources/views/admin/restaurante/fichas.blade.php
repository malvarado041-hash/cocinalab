@extends('admin.layout')
@section('title','Fichas de recetas')
@section('header-title','Fichas de recetas')
@section('content')
<form method="GET" class="module-card"><label>Buscar receta <input name="q" value="{{ request('q') }}"></label><button class="btn-secondary">Buscar</button></form>
<div class="module-grid">@foreach($recetas as $r)<section class="module-card"><h3>{{ $r->Nombre }}</h3>
<p>Estación: {{ $r->estacion }} · Porciones: {{ $r->porciones }}</p>
<p>Alérgenos: {{ $r->alergenos ?: 'Sin declarar: consultar antes de servir' }}</p>
<h4>Ingredientes</h4>@foreach($r->ingredientes as $i)<p>{{ $i->Nombre }} · {{ $i->pivot->cantidad_num ?? $i->pivot->cantidad }} {{ $i->pivot->unidad }}</p>@endforeach
<h4>Preparación</h4><p style="white-space:pre-wrap">{{ $r->Procedimiento ?: 'Preparación pendiente de documentar' }}</p>
</section>@endforeach</div>{{ $recetas->links() }}
@endsection
