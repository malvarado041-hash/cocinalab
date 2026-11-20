@extends('admin.layout')
@section('title','Menú y producción')
@section('header-title','Menú y producción')
@section('content')
<a class="btn-secondary" href="{{ route('admin.menu.fichas') }}">Consultar fichas de recetas y alérgenos</a>
<form method="GET" class="module-card"><label>Buscar producto de menú <input name="q" value="{{ request('q') }}"></label><button class="btn-secondary">Buscar</button></form><p>Variantes, combos y subrecetas copian la composición de las bases al crearse. Los cambios posteriores a la base requieren editar la nueva receta. Registra alérgenos en cada producto.</p><div class="module-grid">@if(auth()->user()->isPrivileged())<form class="module-card" method="POST" action="{{ route('admin.menu.crear') }}">@csrf <h3>Producto, tamaño, combo o extra</h3>@include('admin.partials.campo',['name'=>'nombre','label'=>'Nombre de venta','type'=>'text'])
@include('admin.partials.campo',['name'=>'clase','label'=>'Clase','type'=>'select','options'=>['producto'=>'Producto de inventario','variante'=>'Tamaño o variante','combo'=>'Combo','subreceta'=>'Subreceta','extra'=>'Extra']])
@include('admin.partials.campo',['name'=>'precio','label'=>'Precio por unidad o porción','type'=>'number','step'=>'0.01','min'=>'0.01'])
@include('admin.partials.campo',['name'=>'estacion','label'=>'Estación','type'=>'select','options'=>['caliente'=>'Caliente','fria'=>'Fría','barra'=>'Barra','postres'=>'Postres']])
@include('admin.partials.campo',['name'=>'producto_id','label'=>'Producto directo de inventario','type'=>'select','options'=>[''=>'No aplica']+$productos->mapWithKeys(fn($p)=>[$p->id=>$p->nombre.' ('.$p->unidad.')'])->all(),'required'=>false])
@include('admin.partials.campo',['name'=>'cantidad','label'=>'Unidades de inventario por venta directa','type'=>'number','step'=>'0.000001','required'=>false])
<details><summary>Composición para variantes, combos, subrecetas y extras</summary>
@include('admin.partials.campo',['name'=>'partes[0][base_id]','label'=>'Receta base 1','type'=>'select','options'=>[''=>'Sin componente']+$recetas->pluck('Nombre','id')->all(),'required'=>false])
@include('admin.partials.campo',['name'=>'partes[0][porciones]','label'=>'Porciones de la base','type'=>'number','step'=>'0.0001','required'=>false])
@include('admin.partials.campo',['name'=>'partes[1][base_id]','label'=>'Receta base 2','type'=>'select','options'=>[''=>'Sin componente']+$recetas->pluck('Nombre','id')->all(),'required'=>false])
@include('admin.partials.campo',['name'=>'partes[1][porciones]','label'=>'Porciones de la base','type'=>'number','step'=>'0.0001','required'=>false])
@include('admin.partials.campo',['name'=>'partes[2][base_id]','label'=>'Receta base 3','type'=>'select','options'=>[''=>'Sin componente']+$recetas->pluck('Nombre','id')->all(),'required'=>false])
@include('admin.partials.campo',['name'=>'partes[2][porciones]','label'=>'Porciones de la base','type'=>'number','step'=>'0.0001','required'=>false])
@include('admin.partials.campo',['name'=>'partes[3][base_id]','label'=>'Receta base 4','type'=>'select','options'=>[''=>'Sin componente']+$recetas->pluck('Nombre','id')->all(),'required'=>false])
@include('admin.partials.campo',['name'=>'partes[3][porciones]','label'=>'Porciones de la base','type'=>'number','step'=>'0.0001','required'=>false])
</details><button class="btn-primary">Crear producto</button></form>
@endif<form class="module-card" method="POST" action="{{ route('admin.menu.producir') }}">@csrf <h3>Preparación por lote</h3>@include('admin.partials.campo',['name'=>'receta_id','label'=>'Receta de preparación','type'=>'select','options'=>$recetas->pluck('Nombre','id')])
@include('admin.partials.campo',['name'=>'porciones','label'=>'Porciones de receta utilizadas','type'=>'number','step'=>'0.0001','min'=>'0.0001'])
@include('admin.partials.campo',['name'=>'producto_id','label'=>'Producto de salida','type'=>'select','options'=>$productos->mapWithKeys(fn($p)=>[$p->id=>$p->nombre.' ('.$p->unidad.')'])])
@include('admin.partials.campo',['name'=>'cantidad_real','label'=>'Rendimiento real (unidad del producto)','type'=>'number','step'=>'0.000001','min'=>'0.000001'])
@include('admin.partials.campo',['name'=>'lote','label'=>'Lote nuevo','type'=>'text'])
@include('admin.partials.campo',['name'=>'caducidad','label'=>'Caducidad','type'=>'date','required'=>false])
<button class="btn-primary">Registrar producción</button></form>
</div>@if(auth()->user()->isPrivileged())<div class="module-grid">@foreach($listado as $receta)<details class="module-card"><summary>{{ $receta->Nombre }} · {{ $receta->estacion }} · ${{ $receta->precio_platillo ?? 'Sin precio' }}</summary><form method="POST" action="{{ route('admin.menu.actualizar',$receta) }}">@csrf @method('PUT')<h3>{{ $receta->Nombre }}</h3>@include('admin.partials.campo',['name'=>'vendible','label'=>'Disponible en menú','type'=>'select','options'=>[1=>'Sí',0=>'No'],'value'=>$receta->vendible ? 1 : 0])
@include('admin.partials.campo',['name'=>'precio_platillo','label'=>'Precio de venta','type'=>'number','step'=>'0.01','value'=>$receta->precio_platillo,'required'=>false])
@include('admin.partials.campo',['name'=>'estacion','label'=>'Estación','type'=>'select','options'=>['caliente'=>'Caliente','fria'=>'Fría','barra'=>'Barra','postres'=>'Postres'],'value'=>$receta->estacion])
@include('admin.partials.campo',['name'=>'categoria_menu','label'=>'Categoría comercial','type'=>'text','value'=>$receta->categoria_menu,'required'=>false])
@include('admin.partials.campo',['name'=>'alergenos','label'=>'Alérgenos declarados','type'=>'textarea','value'=>$receta->alergenos,'required'=>false])
<a class="btn-secondary" href="{{ route('admin.recetas.edit',$receta) }}">Editar receta</a><button class="btn-primary">Guardar</button></form></details>
@endforeach</div>{{ $listado->links() }}@endif<section class="module-card"><h3>Producciones recientes</h3>@foreach($producciones as $p)<p>#{{ $p->id }} · {{ $p->lote }} · {{ $p->porciones }} porciones → {{ $p->cantidad_real }} unidades reales</p>@endforeach</section>
@endsection
