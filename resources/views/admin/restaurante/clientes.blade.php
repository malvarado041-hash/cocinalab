@extends('admin.layout')
@section('title','Clientes y pedidos externos')
@section('header-title','Clientes y pedidos externos')
@section('content')
<p>Seguimiento interno de pedidos. La confirmación con el cliente y el reparto se realizan fuera de la aplicación.</p><form method="GET" class="module-card"><label>Buscar cliente <input name="q" value="{{ request('q') }}"></label><button class="btn-secondary">Buscar</button></form><div class="module-grid"><form class="module-card" method="POST" action="{{ route('admin.clientes.guardar') }}">@csrf <h3>Nuevo cliente</h3>@include('admin.partials.campo',['name'=>'nombre','label'=>'Nombre','type'=>'text'])
@include('admin.partials.campo',['name'=>'telefono','label'=>'Teléfono','type'=>'text','required'=>false])
@include('admin.partials.campo',['name'=>'email','label'=>'Correo','type'=>'email','required'=>false])
@include('admin.partials.campo',['name'=>'consentimiento_contacto','label'=>'Autoriza contacto comercial','type'=>'select','options'=>[0=>'No',1=>'Sí']])
<button class="btn-primary">Guardar</button></form>
<form class="module-card" method="POST" action="{{ route('admin.clientes.pedido') }}">@csrf <h3>Pedido para recoger o repartir</h3><a class="btn-secondary" href="{{ route('admin.comandas.create') }}">Abrir cuenta para llevar</a>@include('admin.partials.campo',['name'=>'comanda_id','label'=>'Cuenta para llevar','type'=>'select','options'=>$cuentas->whereNull('cerrada_at')->where('tipo','llevar')->mapWithKeys(fn($c)=>[$c->id=>'#'.$c->id.' '.$c->mesa])])
@include('admin.partials.campo',['name'=>'cliente_id','label'=>'Cliente','type'=>'select','options'=>$clientes->pluck('nombre','id')])
@include('admin.partials.campo',['name'=>'canal','label'=>'Modalidad','type'=>'select','options'=>['recoger'=>'Recoger','reparto'=>'Reparto']])
@include('admin.partials.campo',['name'=>'direccion','label'=>'Dirección (para reparto)','type'=>'text','required'=>false])
@include('admin.partials.campo',['name'=>'cargo_envio','label'=>'Cargo de envío','type'=>'number','step'=>'0.01','min'=>0,'value'=>0])
@include('admin.partials.campo',['name'=>'prometido_para','label'=>'Entrega prometida (hora local)','type'=>'datetime-local','required'=>false])
@include('admin.partials.campo',['name'=>'referencia','label'=>'Referencia única','type'=>'text'])
<button class="btn-primary">Vincular pedido</button></form>
</div><div class="module-grid">@foreach($clientes as $cliente)<form class="module-card" method="POST" action="{{ route('admin.clientes.actualizar',$cliente->id) }}">@csrf @method('PUT')<h3>{{ $cliente->nombre }}</h3><p>Visitas con cuenta cerrada: {{ $historial->where("cliente_id",$cliente->id)->count() }} · Consumo neto de descuentos (antes de devoluciones): ${{ number_format($historial->where("cliente_id",$cliente->id)->sum(fn($c)=>$c->total),2) }}</p>@include('admin.partials.campo',['name'=>'nombre','label'=>'Nombre','type'=>'text','value'=>$cliente->nombre])
@include('admin.partials.campo',['name'=>'telefono','label'=>'Teléfono','type'=>'text','value'=>$cliente->telefono,'required'=>false])
@include('admin.partials.campo',['name'=>'email','label'=>'Correo','type'=>'email','value'=>$cliente->email,'required'=>false])
@include('admin.partials.campo',['name'=>'consentimiento_contacto','label'=>'Autoriza contacto comercial','type'=>'select','options'=>[0=>'No',1=>'Sí'],'value'=>$cliente->consentimiento_contacto])
<button class="btn-primary">Guardar</button></form>
@endforeach</div>{{ $clientes->links() }}<section class="module-card"><h3>Vincular cuenta a cliente</h3>@foreach($cuentas->whereNull("cerrada_at") as $cuenta)<form class="module-card" method="POST" action="{{ route('admin.clientes.vincular',$cuenta) }}">@csrf @method('PUT')<h4>#{{ $cuenta->id }} · {{ $cuenta->mesa }}</h4>@include('admin.partials.campo',['name'=>'cliente_id','label'=>'Cliente','type'=>'select','options'=>$clientes->pluck('nombre','id')])
<button class="btn-primary">Guardar</button></form>
@endforeach</section><section class="module-card"><h3>Seguimiento de pedidos</h3>@foreach($pedidos as $p)<article class="module-card"><h4>{{ $p->referencia }} · {{ $p->canal }} · {{ $p->estado }}</h4><p>{{ $p->direccion }} · {{ $p->repartidor }} · Prometido {{ \App\Models\Ajuste::fecha($p->prometido_para) }}</p><p>Cuenta: {{ $p->estado_cuenta }} {{ $p->cerrada_at?"· Pagada":"" }}</p><a class="btn-secondary" href="{{ route('admin.comandas.show',$p->comanda_id) }}">Abrir cuenta</a>@if(!in_array($p->estado,["entregado","cancelado"]))<form class="module-card" method="POST" action="{{ route('admin.clientes.avanzar',$p->id) }}">@csrf @method('PUT')@include('admin.partials.campo',['name'=>'estado','label'=>'Actualizar entrega','type'=>'select','options'=>['preparando'=>'Preparando','listo'=>'Listo','en_ruta'=>'En ruta','entregado'=>'Entregado','cancelado'=>'Cancelado']])
@include('admin.partials.campo',['name'=>'repartidor','label'=>'Repartidor (para salir en ruta)','type'=>'text','value'=>$p->repartidor,'required'=>false])
@include('admin.partials.campo',['name'=>'motivo','label'=>'Motivo (para cancelar)','type'=>'text','required'=>false])
<button class="btn-primary">Guardar</button></form>
@endif</article>@endforeach</section>
@endsection
