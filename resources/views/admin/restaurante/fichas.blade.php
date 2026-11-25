@extends('admin.layout')
@section('title', 'Recetario')
@section('header-title', 'Recetario')
@section('content')
<p>Consulta las recetas registradas por Administración y Sistemas, sus ingredientes y su preparación. Las más recientes aparecen primero.</p>
<form method="GET" action="{{ route('admin.menu.fichas') }}" class="module-card">
    <label for="buscar-receta">Buscar receta</label>
    <input id="buscar-receta" name="q" value="{{ request('q') }}" maxlength="100">
    <button class="btn-secondary">Buscar</button>
    <a class="btn-secondary" href="{{ route('admin.menu.fichas') }}">Ver todas</a>
    <a class="btn-secondary" href="{{ route('admin.menu.fichas', ['q' => request('q')]) }}">Actualizar recetario</a>
</form>
<p>Mostrando {{ $recetas->firstItem() ?? 0 }} a {{ $recetas->lastItem() ?? 0 }} de {{ $recetas->total() }} recetas.</p>
<div class="module-grid">
    @forelse($recetas as $r)
        <article class="module-card">
            @if($r->imagenes->isNotEmpty() || filled($r->Imagenes))
                <img src="{{ $r->portada }}" alt="{{ $r->Nombre }}" loading="lazy" style="width:100%;height:200px;object-fit:cover;border-radius:12px;margin-bottom:12px">
            @endif
            <h3>{{ $r->Nombre }}</h3>
            <p>{{ $r->TipoC }} · Estación: {{ $r->estacion }} · Porciones: {{ $r->porciones }}</p>
            <p>Alérgenos: {{ $r->alergenos ?: 'Sin declarar: consultar antes de servir' }}</p>
            <h4>Ingredientes</h4>
            @forelse($r->ingredientes as $i)
                <p>{{ $i->Nombre }} · {{ $i->pivot->cantidad_num ?? $i->pivot->cantidad }} {{ $i->pivot->unidad }}</p>
            @empty
                <p>Ingredientes pendientes de registrar.</p>
            @endforelse
            <h4>Preparación</h4>
            <p style="white-space:pre-wrap">{{ $r->Procedimiento ?: 'Preparación pendiente de documentar' }}</p>
        </article>
    @empty
        <section class="module-card">
            <p>{{ request()->filled('q') ? 'No se encontraron recetas con esa búsqueda.' : 'Todavía no hay recetas registradas. Administrador o Sistemas puede darlas de alta desde Recetas.' }}</p>
        </section>
    @endforelse
</div>
{{ $recetas->links() }}
@endsection
