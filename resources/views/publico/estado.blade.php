@extends('layouts.publico')
@section('titulo', 'Estado del pedido')
@push('head')@if (! in_array($pedido->estado, ['entregado', 'anulado']))<meta http-equiv="refresh" content="20">@endif @endpush
@section('contenido')
<div class="py-4" style="max-width:640px">
    <a href="{{ route('menu') }}"><i class="bi bi-arrow-left"></i> Volver al menú</a>
        @php
            $web = $pedido->esWeb();
            $pasos = $web ? ['por_confirmar' => 'Recibido', 'nuevo' => 'Confirmado', 'en_horno' => 'En el horno', 'listo' => 'Listo para recoger', 'entregado' => 'Entregado']
                          : ['nuevo' => 'Recibido', 'en_horno' => 'En el horno', 'listo' => 'Listo', 'entregado' => 'Entregado'];
            $claves = array_keys($pasos); $n = array_search($pedido->estado, $claves, true); $n = $n === false ? -1 : $n;
            $mensajes = ['por_confirmar' => 'La pizzería está revisando tu pedido. En unos minutos lo confirma.',
                'nuevo' => 'Tu pedido fue confirmado y entra al horno en breve.', 'en_horno' => 'Tu pizza está en el horno.',
                'listo' => '¡Ya está lista! Pasa a recogerla: ' . config('rafaga.direccion') . '.', 'entregado' => 'Pedido entregado. ¡Buen provecho!'];
        @endphp
        <div class="panel mt-3 aparece">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div><h1>Pedido #{{ $pedido->id_pedido }}</h1><p class="muted mb-0">{{ $pedido->fecha->translatedFormat('j \d\e F, H:i') }} · {{ $pedido->cliente->nombre }} @if ($web)· para recoger @endif</p></div>
                <span class="pill pill-{{ $pedido->estado }}">{{ $pedido->estado === 'listo' && $web ? 'Listo para recoger' : $pedido->estadoTexto() }}</span>
            </div>
            @if ($pedido->estado === 'anulado')
                <div class="alert alert-warning mt-3 mb-0">Este pedido fue {{ $web && ! $pedido->id_empleado ? 'rechazado' : 'anulado' }}{{ $pedido->motivo_anulacion ? ': ' . $pedido->motivo_anulacion : '' }}. Si tienes dudas, llámanos al {{ config('rafaga.telefono') }}.</div>
            @else
                <div class="pasos">@foreach ($pasos as $k => $paso)<div class="paso {{ $loop->index <= $n ? 'hecho' : '' }}">{{ $paso }}</div>@endforeach</div>
                <p class="mb-2"><b>{{ $mensajes[$pedido->estado] ?? '' }}</b></p>
                @if (! in_array($pedido->estado, ['entregado']))<p class="small-muted">Esta página se actualiza sola cada 20 segundos. Guarda este enlace para volver a ver tu pedido.</p>@endif
            @endif
            <table class="table">
                @foreach ($pedido->detalles as $d)
                    <tr><td>{{ $d->cantidad }} × {{ $d->pizza->nombre }} <span class="small-muted">{{ mb_strtolower($d->tamano->nombre) }}</span></td><td class="num">@bs($d->subtotal)</td></tr>
                @endforeach
                <tr><td><b>Total</b></td><td class="num"><b>@bs($pedido->total)</b></td></tr>
            </table>
            @unless ($pedido->estado === 'anulado')
                <p class="mt-3 mb-0">@if ($pedido->saldo() > 0)<span class="pill pill-debe">Por pagar al recoger @bs($pedido->saldo())</span> <span class="small-muted">QR o efectivo</span>@else<span class="pill pill-ok">Pagado</span>@endif</p>
            @endunless
        </div>
</div>
@endsection
