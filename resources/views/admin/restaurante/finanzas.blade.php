@extends('admin.layout')
@section('title','Administración de caja')
@section('header-title','Administración de caja')
@section('content')
<p>Los pagos, gastos y devoluciones se registran aquí después de realizarse. Las tarjetas se procesan en la terminal externa.</p><div class="module-grid">@if($caja)<form class="module-card" method="POST" action="{{ route('admin.finanzas.movimiento') }}">@csrf <h3>Movimiento de efectivo</h3><p>Efectivo esperado ${{ number_format(app(\App\Services\CajaService::class)->esperado($caja),2) }}</p>@include('admin.partials.campo',['name'=>'tipo','label'=>'Movimiento','type'=>'select','options'=>['ingreso'=>'Ingreso','gasto'=>'Gasto','retiro'=>'Retiro']])
@include('admin.partials.campo',['name'=>'importe','label'=>'Importe','type'=>'number','step'=>'0.01','min'=>'0.01'])
@include('admin.partials.campo',['name'=>'motivo','label'=>'Motivo','type'=>'text'])
@include('admin.partials.campo',['name'=>'categoria','label'=>'Categoría del gasto','type'=>'text','required'=>false])
@include('admin.partials.campo',['name'=>'referencia','label'=>'Referencia única','type'=>'text'])
<button class="btn-primary">Guardar</button></form>
<form class="module-card" method="POST" action="{{ route('admin.caja.cerrar',$caja) }}">@csrf @method('PUT')<h3>Arqueo por denominaciones</h3>@include('admin.partials.campo',['name'=>'denominaciones[100000]','label'=>'Cantidad de $1000','type'=>'number','min'=>0,'value'=>0])
@include('admin.partials.campo',['name'=>'denominaciones[50000]','label'=>'Cantidad de $500','type'=>'number','min'=>0,'value'=>0])
@include('admin.partials.campo',['name'=>'denominaciones[20000]','label'=>'Cantidad de $200','type'=>'number','min'=>0,'value'=>0])
@include('admin.partials.campo',['name'=>'denominaciones[10000]','label'=>'Cantidad de $100','type'=>'number','min'=>0,'value'=>0])
@include('admin.partials.campo',['name'=>'denominaciones[5000]','label'=>'Cantidad de $50','type'=>'number','min'=>0,'value'=>0])
@include('admin.partials.campo',['name'=>'denominaciones[2000]','label'=>'Cantidad de $20','type'=>'number','min'=>0,'value'=>0])
@include('admin.partials.campo',['name'=>'denominaciones[1000]','label'=>'Cantidad de $10','type'=>'number','min'=>0,'value'=>0])
@include('admin.partials.campo',['name'=>'denominaciones[500]','label'=>'Cantidad de $5','type'=>'number','min'=>0,'value'=>0])
@include('admin.partials.campo',['name'=>'denominaciones[200]','label'=>'Cantidad de $2','type'=>'number','min'=>0,'value'=>0])
@include('admin.partials.campo',['name'=>'denominaciones[100]','label'=>'Cantidad de $1','type'=>'number','min'=>0,'value'=>0])
@include('admin.partials.campo',['name'=>'denominaciones[50]','label'=>'Cantidad de $0.5','type'=>'number','min'=>0,'value'=>0])
<button class="btn-primary">Cerrar caja con arqueo</button></form>
@else<section class="module-card"><a class="btn-primary" href="{{ route('admin.caja.index') }}">Abrir caja</a></section>@endif
@if(auth()->user()->isPrivileged())<form class="module-card" method="POST" action="{{ route('admin.finanzas.gasto') }}">@csrf <h3>Gasto pagado fuera de caja</h3>@include('admin.partials.campo',['name'=>'fecha','label'=>'Fecha','type'=>'date'])
@include('admin.partials.campo',['name'=>'categoria','label'=>'Categoría','type'=>'text'])
@include('admin.partials.campo',['name'=>'importe','label'=>'Importe','type'=>'number','step'=>'0.01','min'=>'0.01'])
@include('admin.partials.campo',['name'=>'descripcion','label'=>'Descripción','type'=>'text'])
@include('admin.partials.campo',['name'=>'referencia','label'=>'Referencia única','type'=>'text'])
<button class="btn-primary">Guardar</button></form>
@endif</div><div class="module-grid">@foreach($cuentas as $c)<section class="module-card"><h3>Cuenta #{{ $c->id }} · {{ $c->mesa }}</h3><p>Subtotal ${{ $c->subtotal }} · Descuento ${{ $c->descuento }} · Total ${{ $c->total }}</p>@if(auth()->user()->isPrivileged())<form class="module-card" method="POST" action="{{ route('admin.finanzas.descuento',$c) }}">@csrf @method('PUT')@include('admin.partials.campo',['name'=>'descuento','label'=>'Descuento total autorizado','type'=>'number','step'=>'0.01','min'=>0,'value'=>$c->descuento])
@include('admin.partials.campo',['name'=>'motivo','label'=>'Motivo de autorización','type'=>'text'])
<button class="btn-primary">Autorizar descuento</button></form>
@endif @if($c->estado==="servida")<form class="module-card" method="POST" action="{{ route('admin.finanzas.separar',$c) }}">@csrf @include('admin.partials.campo',['name'=>'comensal','label'=>'Comensal que paga por separado','type'=>'number','min'=>1])
<button class="btn-primary">Separar cuenta</button></form>
@endif</section>@endforeach</div>@if(auth()->user()->isPrivileged())<div class="module-grid">@foreach($cerradas as $c)<form class="module-card" method="POST" action="{{ route('admin.finanzas.devolver',$c) }}">@csrf <h3>Devolución · cuenta #{{ $c->id }}</h3>@include('admin.partials.campo',['name'=>'metodo','label'=>'Método original','type'=>'select','options'=>['efectivo'=>'Efectivo','tarjeta'=>'Tarjeta']])
@include('admin.partials.campo',['name'=>'importe','label'=>'Importe devuelto','type'=>'number','step'=>'0.01','min'=>'0.01'])
@include('admin.partials.campo',['name'=>'motivo','label'=>'Motivo','type'=>'text'])
@include('admin.partials.campo',['name'=>'referencia','label'=>'Referencia única','type'=>'text'])
<button class="btn-primary">Registrar devolución</button></form>
@endforeach</div>@endif<section class="module-card"><h3>Cierres y revisión</h3>@foreach($cierres as $c)<p>Caja #{{ $c->id }} · Esperado ${{ $c->efectivo_esperado }} · Contado ${{ $c->efectivo_contado }} · Diferencia ${{ $c->diferencia }} · {{ $c->revision }}</p>@if(auth()->user()->isPrivileged())<form class="module-card" method="POST" action="{{ route('admin.finanzas.revisar',$c) }}">@csrf @method('PUT')@include('admin.partials.campo',['name'=>'revision','label'=>'Comentario de revisión','type'=>'text'])
<button class="btn-primary">Revisar cierre</button></form>
@endif @endforeach</section><section class="module-card"><h3>Movimientos recientes</h3>@foreach($movimientos as $m)<p>{{ $m->referencia }} · {{ $m->tipo }} · ${{ $m->importe }} · {{ $m->motivo }}</p>@endforeach<h3>Gastos</h3>@foreach($gastos as $g)<p>{{ $g->fecha }} · {{ $g->categoria }} · ${{ $g->importe }} · {{ $g->descripcion }}</p>@endforeach<h3>Devoluciones</h3>@foreach($devoluciones as $d)<p>{{ $d->referencia }} · cuenta #{{ $d->comanda_id }} · ${{ $d->importe }} · {{ $d->motivo }}</p>@endforeach</section>
@endsection
