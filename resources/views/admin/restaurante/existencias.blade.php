@extends('admin.layout')
@section('title','Inventario por área')
@section('header-title','Inventario por área')
@section('content')
<p>El stock total incluye todas las áreas. Los traslados no aumentan ni disminuyen el total. Las nuevas recepciones ingresan al almacén central.</p><div class="module-grid">@if(auth()->user()->isPrivileged())<form class="module-card" method="POST" action="{{ route('admin.existencias.ubicacion') }}">@csrf <h3>Nueva área</h3>@include('admin.partials.campo',['name'=>'nombre','label'=>'Nombre del área','type'=>'text'])
@include('admin.partials.campo',['name'=>'estacion','label'=>'Estación que consume de esta área','type'=>'select','options'=>[''=>'Sin estación','caliente'=>'Caliente','fria'=>'Fría','barra'=>'Barra','postres'=>'Postres'],'required'=>false])
<button class="btn-primary">Guardar</button></form>
@endif<form class="module-card" method="POST" action="{{ route('admin.existencias.trasladar') }}">@csrf <h3>Traslado interno</h3>@include('admin.partials.campo',['name'=>'producto_id','label'=>'Producto','type'=>'select','options'=>$productos->mapWithKeys(fn($p)=>[$p->id=>$p->nombre.' ('.$p->unidad.')'])])
@include('admin.partials.campo',['name'=>'origen_id','label'=>'Origen','type'=>'select','options'=>[''=>'Almacén central']+$ubicaciones->pluck('nombre','id')->all(),'required'=>false])
@include('admin.partials.campo',['name'=>'destino_id','label'=>'Destino','type'=>'select','options'=>[''=>'Almacén central']+$ubicaciones->pluck('nombre','id')->all(),'required'=>false])
@include('admin.partials.campo',['name'=>'cantidad','label'=>'Cantidad','type'=>'number','step'=>'0.000001','min'=>'0.000001'])
@include('admin.partials.campo',['name'=>'motivo','label'=>'Motivo','type'=>'text'])
<button class="btn-primary">Trasladar</button></form>
</div><form method="GET" class="module-card"><label>Buscar producto <input name="q" value="{{ request('q') }}"></label>@include('admin.partials.campo',['name'=>'ubicacion_id','label'=>'Consultar área','type'=>'select','options'=>[''=>'Almacén central']+$ubicaciones->pluck('nombre','id')->all(),'value'=>$area,'required'=>false])
<button class="btn-secondary">Consultar</button></form><div class="module-grid">@foreach($listado as $p)<section class="module-card"><h3>{{ $p->nombre }}</h3><p>Total {{ $p->stock }} {{ $p->unidad }} · En área: {{ $saldos->saldo($p,$area) }}</p><form class="module-card" method="POST" action="{{ route('admin.existencias.contar') }}">@csrf <input type="hidden" name="producto_id" value="{{ $p->id }}"><input type="hidden" name="ubicacion_id" value="{{ $area }}"><input type="hidden" name="teorico" value="{{ $saldos->saldo($p,$area) }}">@include('admin.partials.campo',['name'=>'real','label'=>'Cantidad física contada','type'=>'number','step'=>'0.000001','min'=>0])
@include('admin.partials.campo',['name'=>'motivo','label'=>'Motivo de la diferencia','type'=>'text'])
<button class="btn-primary">{{ auth()->user()->isPrivileged() ? "Conciliar conteo" : "Enviar conteo a aprobación" }}</button></form>
</section>@endforeach</div>{{ $listado->links() }}<section class="module-card"><h3>Diferencias registradas</h3>@foreach($conteos as $c)<p>Producto #{{ $c->producto_id }} · Teórico {{ $c->teorico }} · Real {{ $c->real }} · Diferencia {{ round($c->real-$c->teorico,6) }} · {{ $c->motivo }}</p>@endforeach</section><section class="module-card"><h3>Traslados recientes</h3>@foreach($traslados as $t)<p>Producto #{{ $t->producto_id }} · {{ $t->cantidad }} · {{ $t->origen_id??"Central" }} → {{ $t->destino_id??"Central" }} · {{ $t->motivo }}</p>@endforeach</section>
<section class="module-card"><h3>Conteos enviados a aprobación</h3>
@foreach($solicitudes as $c)<p>Producto #{{ $c->producto_id }} · Real {{ $c->real }} · {{ $c->estado }} · {{ $c->motivo }}</p>
@if(auth()->user()->isPrivileged() && $c->estado === 'pendiente')<form method="POST" action="{{ route('admin.existencias.aprobar',$c->id) }}">@csrf @method('PUT')<button class="btn-primary">Aprobar y conciliar</button></form>@endif
@endforeach</section>
@endsection
