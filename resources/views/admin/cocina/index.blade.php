@extends('admin.layout')

@section('title', 'Cocina')

@section('header-title', 'Pantalla de cocina')

@section('header-actions')
<button type="button" onclick="location.reload()" class="btn-secondary text-sm px-4 py-2">
    <i class="fas fa-rotate mr-2"></i> Actualizar
</button>
@endsection

@section('content')
<form method="GET" class="module-actions"><label>Estación <select name="estacion" class="border rounded p-2"><option value="">Todas</option>@foreach(['caliente'=>'Caliente','fria'=>'Fría','barra'=>'Barra','postres'=>'Postres'] as $key=>$label)<option value="{{ $key }}" @selected($estacion===$key)>{{ $label }}</option>@endforeach</select></label><button class="btn-secondary">Filtrar</button></form>
<p id="kds-conexion" role="status"></p>
<div class="fade-in flex flex-col h-full" id="kds">
@include('admin.cocina._pedidos')
</div>
@endsection

@push('scripts')
<script>
let actualizando = false;
setInterval(async () => {
    if(actualizando || document.hidden) return;
    actualizando=true;
    try {
        const url=new URL(location.href);url.searchParams.set('fragmento','1');
        const response=await fetch(url,{headers:{Accept:'application/json'}});
        if(!response.ok) throw new Error();
        const data=await response.json();
        if(!document.querySelector('#kds button:focus')) document.getElementById('kds').innerHTML=data.html;
        document.getElementById('kds-conexion').textContent='Actualizado '+new Date().toLocaleTimeString();
    } catch(error) {document.getElementById('kds-conexion').textContent='Sin conexión. Reintentando…';}
    finally {actualizando=false;}
},10000);
</script>
@endpush
