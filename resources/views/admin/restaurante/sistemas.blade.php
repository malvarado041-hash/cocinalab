@extends('admin.layout')
@section('title','Sistemas')
@section('header-title','Sistemas')
@section('content')
<p>Sistemas tiene acceso completo a todas las áreas y funciones de la aplicación.</p>
<div class="module-actions"><a class="btn-primary" href="{{ route('admin.dashboard') }}">Operación de hoy</a><a class="btn-secondary" href="{{ route('admin.inicio') }}">Todas las áreas</a></div>
<div class="module-grid"><section class="module-card"><h3>Estado del servicio</h3><p>Conexión a base de datos disponible.</p><p>Usuarios pendientes: {{ $usuarios }}</p></section>
<section class="module-card"><h3>Administración técnica</h3>
<a class="btn-secondary" href="{{ route('admin.users.index') }}">Usuarios y accesos</a>
<a class="btn-secondary" href="{{ route('admin.auditoria') }}">Auditoría</a>
@foreach(['almacen'=>'Productos','proveedores'=>'Proveedores','recetas'=>'Recetas','comandas'=>'Comandas','users'=>'Usuarios'] as $modulo=>$nombre)
<a class="btn-secondary" href="{{ route('admin.'.$modulo.'.trashed') }}">{{ $nombre }} dados de baja</a>
@endforeach</section><section class="module-card"><h3>Respaldos disponibles</h3>
@forelse($respaldos as $r)<p>{{ $r['nombre'] }} · {{ $r['fecha'] }}</p>@empty<p>Sin respaldos locales.</p>@endforelse
<p>Crear respaldo: <code>php artisan db:backup</code>. La restauración se ejecuta desde consola con verificación de integridad.</p>
</section></div>
@endsection
