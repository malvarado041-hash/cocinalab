@extends('admin.layout')
@section('title','Compras y proveedores')
@section('header-title','Compras y proveedores')
@section('content')
<div class="module-grid"><form class="module-card" method="POST" action="{{ route('admin.compras.crear') }}">@csrf <h3>Solicitud de compra</h3>@include('admin.partials.campo',['name'=>'proveedor_id','label'=>'Proveedor','type'=>'select','options'=>$proveedores->pluck('nombre','id')])
@include('admin.partials.campo',['name'=>'motivo','label'=>'Motivo','type'=>'textarea'])
@include('admin.partials.campo',['name'=>'lineas[0][producto_id]','label'=>'Producto 1','type'=>'select','options'=>[''=>'Sin producto']+$productos->mapWithKeys(fn($p)=>[$p->id=>$p->nombre.' ('.$p->unidad.')'])->all(),'required'=>false])
@include('admin.partials.campo',['name'=>'lineas[0][cantidad]','label'=>'Cantidad (unidad del producto)','type'=>'number','step'=>'0.000001','required'=>false])
@include('admin.partials.campo',['name'=>'lineas[0][precio]','label'=>'Precio unitario cotizado','type'=>'number','step'=>'0.0001','required'=>false])
@include('admin.partials.campo',['name'=>'lineas[1][producto_id]','label'=>'Producto 2','type'=>'select','options'=>[''=>'Sin producto']+$productos->mapWithKeys(fn($p)=>[$p->id=>$p->nombre.' ('.$p->unidad.')'])->all(),'required'=>false])
@include('admin.partials.campo',['name'=>'lineas[1][cantidad]','label'=>'Cantidad (unidad del producto)','type'=>'number','step'=>'0.000001','required'=>false])
@include('admin.partials.campo',['name'=>'lineas[1][precio]','label'=>'Precio unitario cotizado','type'=>'number','step'=>'0.0001','required'=>false])
@include('admin.partials.campo',['name'=>'lineas[2][producto_id]','label'=>'Producto 3','type'=>'select','options'=>[''=>'Sin producto']+$productos->mapWithKeys(fn($p)=>[$p->id=>$p->nombre.' ('.$p->unidad.')'])->all(),'required'=>false])
@include('admin.partials.campo',['name'=>'lineas[2][cantidad]','label'=>'Cantidad (unidad del producto)','type'=>'number','step'=>'0.000001','required'=>false])
@include('admin.partials.campo',['name'=>'lineas[2][precio]','label'=>'Precio unitario cotizado','type'=>'number','step'=>'0.0001','required'=>false])
@include('admin.partials.campo',['name'=>'lineas[3][producto_id]','label'=>'Producto 4','type'=>'select','options'=>[''=>'Sin producto']+$productos->mapWithKeys(fn($p)=>[$p->id=>$p->nombre.' ('.$p->unidad.')'])->all(),'required'=>false])
@include('admin.partials.campo',['name'=>'lineas[3][cantidad]','label'=>'Cantidad (unidad del producto)','type'=>'number','step'=>'0.000001','required'=>false])
@include('admin.partials.campo',['name'=>'lineas[3][precio]','label'=>'Precio unitario cotizado','type'=>'number','step'=>'0.0001','required'=>false])
<button class="btn-primary">Solicitar compra</button></form>
<section class="module-card"><h3>Saldos con proveedores</h3>@foreach($proveedores as $p)<p>{{ $p->nombre }}: ${{ number_format($saldos[$p->id],2) }} {{ $saldos[$p->id]<0 ? "(saldo a favor)" : "" }}</p>@endforeach</section>@if(auth()->user()->isPrivileged())<form class="module-card" method="POST" action="{{ route('admin.compras.pago') }}">@csrf <h3>Registrar pago ya realizado</h3><p>Registro administrativo de un pago externo.</p>@include('admin.partials.campo',['name'=>'proveedor_id','label'=>'Proveedor','type'=>'select','options'=>$proveedores->pluck('nombre','id')])
@include('admin.partials.campo',['name'=>'importe','label'=>'Importe','type'=>'number','step'=>'0.01','min'=>'0.01'])
@include('admin.partials.campo',['name'=>'referencia','label'=>'Referencia única del pago','type'=>'text'])
<button class="btn-primary">Guardar</button></form>
@endif</div><section class="module-card"><h3>Órdenes y precios cotizados</h3>@foreach($ordenes as $o)<article class="module-card"><h4>Orden #{{ $o->id }} · {{ $proveedores->firstWhere("id",$o->proveedor_id)?->nombre }} · {{ $o->estado }}</h4><p>{{ $o->motivo }}</p>@if($o->estado==="solicitada" && auth()->user()->isPrivileged())<form class="module-card" method="POST" action="{{ route('admin.compras.aprobar',$o->id) }}">@csrf @method('PUT')<button class="btn-primary">Aprobar compra</button></form>
@endif @foreach($lineas->where("orden_id",$o->id) as $l)<p>{{ $productos->firstWhere("id",$l->producto_id)?->nombre }} · {{ $l->cantidad }} × ${{ $l->precio }} · Recibido {{ $l->recibida }} · Devuelto {{ $l->devuelta }}</p>@if(in_array($o->estado,["aprobada","parcial"]) && $l->recibida<$l->cantidad)<form class="module-card" method="POST" action="{{ route('admin.compras.recibir',$l->id) }}">@csrf @include('admin.partials.campo',['name'=>'cantidad','label'=>'Cantidad recibida','type'=>'number','step'=>'0.000001','min'=>'0.000001'])
@include('admin.partials.campo',['name'=>'referencia','label'=>'Referencia única de recepción','type'=>'text'])
@include('admin.partials.campo',['name'=>'factura','label'=>'Factura o remisión','type'=>'text','required'=>false])
@include('admin.partials.campo',['name'=>'lote','label'=>'Lote','type'=>'text'])
@include('admin.partials.campo',['name'=>'caducidad','label'=>'Caducidad','type'=>'date','required'=>false])
<button class="btn-primary">Recibir compra</button></form>
@endif @endforeach</article>@endforeach</section><section class="module-card"><h3>Devoluciones por recepción</h3>@foreach($recepciones as $a)<p>{{ $a->referencia }} · Factura {{ $a->factura }} · Recibido {{ $a->cantidad }} · Devuelto {{ $a->devuelta }}</p><form class="module-card" method="POST" action="{{ route('admin.compras.devolver',$a->id) }}">@csrf @include('admin.partials.campo',['name'=>'cantidad','label'=>'Cantidad a devolver del lote','type'=>'number','step'=>'0.000001','min'=>'0.000001'])
@include('admin.partials.campo',['name'=>'motivo','label'=>'Motivo de devolución','type'=>'text'])
<button class="btn-primary">Registrar devolución</button></form>
@endforeach</section><section class="module-card"><h3>Pagos registrados</h3>@foreach($pagos as $p)<p>{{ $p->referencia }} · ${{ $p->importe }} · {{ \App\Models\Ajuste::fecha($p->created_at) }}</p>@endforeach</section>
<section class="module-card"><h3>Comparación de cotizaciones por proveedor</h3><div class="table-scroll" role="region" tabindex="0" aria-label="Precios cotizados"><table><thead><tr><th>Producto</th><th>Unidad</th><th>Proveedor</th><th>Mínimo</th><th>Máximo</th></tr></thead><tbody>@foreach($comparacion as $p)<tr><td>{{ $p->nombre }}</td><td>{{ $p->unidad }}</td><td>{{ $p->proveedor }}</td><td>${{ $p->minimo }}</td><td>${{ $p->maximo }}</td></tr>@endforeach</tbody></table></div></section>
@endsection
