@extends('layouts.app')
@section('titulo', 'Pedido #' . $pedido->id_pedido)
@section('contenido')
@include('partials.volver', ['url' => route('pedidos.index'), 'texto' => 'Volver a pedidos'])
<div class="titulo no-print">
    <div><h1>Pedido #{{ $pedido->id_pedido }}</h1><p>Nota de venta</p></div>
    <div class="d-flex gap-2 flex-wrap">
        @if ($pedido->estado === 'por_confirmar')
            <form method="POST" action="{{ route('web.confirmar', $pedido) }}">@csrf<button class="btn btn-primary"><i class="bi bi-check2-circle"></i> Confirmar pedido web</button></form>
        @elseif ($pedido->saldo() > 0)<a class="btn btn-primary" href="{{ route('pagos.create', $pedido) }}">Cobrar @bs($pedido->saldo())</a>@endif
        @if ($pedido->estado === 'listo')
            <form method="POST" action="{{ route('pedidos.entregar', $pedido) }}">@csrf<button class="btn btn-soft">Marcar entregado</button></form>
            @if ($pedido->esWeb() && $pedido->pagado() == 0)
                <form method="POST" action="{{ route('web.no-recogido', $pedido) }}" onsubmit="return confirm('¿El cliente no pasó a recoger el pedido #{{ $pedido->id_pedido }}? Se anula con el motivo «No lo recogieron» y el stock no vuelve (la pizza ya está hecha).')">@csrf<button class="btn btn-outline-secondary">No lo recogieron</button></form>
            @endif
        @endif
        <button class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir</button>
        <a class="btn btn-outline-secondary" href="{{ route('pedidos.create') }}">Nuevo pedido</a>
    </div>
</div>
<div class="row g-3">
    <div class="col-lg-7">
        <div class="panel nota">
            <div class="encabezado">
                <div class="d-flex align-items-center gap-2">@include('partials.logo', ['logoTam' => 30])<div><b style="font-size:17px">Pizzería Ráfaga</b><div class="small-muted">Yapacaní · Nota de venta (no válida como factura)</div></div></div>
                <div class="text-end"><b style="font-size:17px">N.º {{ str_pad($pedido->id_pedido, 6, '0', STR_PAD_LEFT) }}</b><div class="small-muted">{{ $pedido->fecha->format('d/m/Y H:i') }}</div></div>
            </div>
            <p class="mb-2">Cliente: <b>{{ $pedido->clienteTexto() }}</b>{{ $pedido->cliente->telefono ? ' · ' . $pedido->cliente->telefono : '' }}<br>Atendió: {{ $pedido->empleado?->nombre ?? '— (pedido web sin confirmar)' }} @if ($pedido->esWeb())· <span class="pill pill-web"><i class="bi bi-globe2"></i> pedido web, para recoger</span>@endif</p>
            @unless ($pedido->cliente->esMostrador())<p class="small mb-2"><span class="pill pill-puntos"><i class="bi bi-star-fill"></i> {{ $pedido->cliente->puntos() }} puntos</span> <span class="small-muted">1 punto por visita (pedido entregado)</span></p>@endunless
            <table class="table">
                <thead><tr><th>Pizza</th><th class="num">Cant.</th><th class="num">P. unit.</th><th class="num">Subtotal</th></tr></thead>
                @foreach ($pedido->detalles as $d)
                    <tr><td>{{ $d->pizza->nombre }} <span class="small-muted">{{ mb_strtolower($d->tamano->nombre) }}</span></td><td class="num">{{ $d->cantidad }}</td><td class="num">@bs($d->precio_unitario)</td><td class="num">@bs($d->subtotal)</td></tr>
                @endforeach
            </table>
            <div class="text-end mt-2">
                @if ((float) $pedido->descuento > 0)<div>Subtotal @bs($pedido->subtotal())</div><div>Descuento − @bs($pedido->descuento)</div>@endif
                <div style="font-size:20px;font-weight:700">Total @bs($pedido->total)</div>
                @foreach ($pedido->pagos as $pago)
                    <div class="{{ $pago->monto < 0 ? 'text-danger' : '' }}">{{ $pago->monto < 0 ? 'Devolución' : 'Pago' }} {{ $pago->metodoTexto() }}: @bs($pago->monto)
                        @if ($pago->metodo_pago === 'efectivo' && $pago->monto_recibido) <span class="small-muted">(recibido @bs($pago->monto_recibido) · cambio @bs($pago->cambio()))</span>@endif</div>
                @endforeach
                @if ($pedido->saldo() > 0)<div class="mt-1"><span class="pill pill-debe">Saldo pendiente @bs($pedido->saldo())</span></div>@endif
            </div>
            <p class="small-muted mt-3 mb-0">Consulta el estado en el menú con el número {{ $pedido->id_pedido }} y tu teléfono. ¡Gracias!</p>
        </div>
    </div>
    <div class="col-lg-5 no-print">
        <div class="panel">
            <div class="panel-titulo">Estado</div>
            <p class="mt-2"><span class="pill pill-{{ $pedido->estado }}">{{ $pedido->estadoTexto() }}</span>
                @if ($pedido->motivo_anulacion)<br><span class="small-muted">Motivo: {{ $pedido->motivo_anulacion }}</span>@endif</p>
            @if ($pedido->puedePasarA('anulado'))
                <form method="POST" action="{{ route('pedidos.anular', $pedido) }}" onsubmit="return confirm('¿Anular el pedido #{{ $pedido->id_pedido }}? Se repone el stock y se devuelve lo cobrado.')">
                    @csrf
                    <label class="form-label" for="motivo">{{ $pedido->estado === 'por_confirmar' ? 'Rechazar pedido web' : 'Anular pedido (solo antes de entrar al horno)' }}</label>
                    <input class="form-control mb-2" id="motivo" name="motivo" placeholder="Motivo de la anulación" required>
                    <button class="btn btn-outline-secondary w-100">{{ $pedido->estado === 'por_confirmar' ? 'Rechazar' : 'Anular pedido' }}</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
