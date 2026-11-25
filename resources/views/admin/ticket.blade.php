@extends('admin.layout')
@section('title', 'Ticket de cuenta')
@section('header-title','Ticket de cuenta')
@section('content')
<article class="ticket-print bg-white rounded-xl p-6 max-w-xl">@if(\App\Models\Ajuste::valor('demo_activo')==='1')<p class="font-bold">TICKET DEMO · SIN VALOR COMERCIAL</p>@endif<h2>{{ \App\Models\Ajuste::valor('nombre_restaurante','CocinaLab') }}</h2><p>{{ \App\Models\Ajuste::valor('direccion') }} · {{ \App\Models\Ajuste::valor('telefono') }}</p><p>Cuenta #{{ $comanda->id }} · {{ $comanda->mesa }} · {{ \App\Models\Ajuste::fecha($comanda->cerrada_at) }}</p>
@foreach($comanda->items->where('estado','!=','cancelado') as $i)<p>{{ $i->cantidad }} × {{ $i->receta?->Nombre }} · ${{ number_format($i->subtotal,2) }}</p>@endforeach
<p>Subtotal ${{ number_format($comanda->subtotal,2) }} · Descuento ${{ number_format($comanda->descuento,2) }}</p><p>Envío ${{ number_format($comanda->cargo_envio,2) }}</p><p>Propina ${{ number_format($comanda->propina,2) }} · Total pagado ${{ number_format($comanda->total+$comanda->propina,2) }}</p><strong>Total ${{ number_format($comanda->total,2) }}</strong>
@foreach($cobros as $p)<p>{{ ucfirst($p->metodo) }}: ${{ number_format($p->importe,2) }} · Recibido ${{ number_format($p->recibido,2) }} · Cambio ${{ number_format($p->cambio,2) }}</p>@endforeach
<p>{{ \App\Models\Ajuste::valor('mensaje_ticket','Gracias por tu visita') }} · {{ \App\Models\Ajuste::valor('moneda','MXN') }}</p><div class="flex flex-wrap gap-3 mt-4 print:hidden">
    <button onclick="window.print()" class="btn-primary p-2">Imprimir ticket</button>
    <a href="{{ route('admin.caja.index') }}" class="btn-secondary p-2">Volver a caja</a>
</div></article>
@endsection
