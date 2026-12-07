@extends('layouts.app')
@section('titulo', 'Pedidos')
@section('body-attr', 'data-recarga-web=1')
@php
    $porConfirmar = $web->where('estado', 'por_confirmar');
    $webAtendidos = $web->where('estado', '!=', 'por_confirmar');
@endphp
@section('contenido')
<div class="titulo">
    <div><h1>Pedidos</h1><p>{{ $fecha->isToday() ? 'Hoy' : $fecha->translatedFormat('l j \d\e F') }} · {{ $mostrador->total() }} de mostrador · {{ $web->count() }} web</p></div>
    <a href="{{ route('pedidos.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo pedido</a>
</div>
<form class="d-flex flex-wrap gap-2 mb-3" method="GET">
    <input type="date" class="form-control" style="width:170px" name="fecha" value="{{ $fecha->format('Y-m-d') }}" aria-label="Fecha">
    <select class="form-select" style="width:180px" name="estado" aria-label="Estado">
        <option value="">Todos los estados</option>
        @foreach (\App\Models\Pedido::ESTADOS as $k => $t)<option value="{{ $k }}" @selected(request('estado') === $k)>{{ $t }}</option>@endforeach
    </select>
    <input class="form-control" style="width:240px" name="buscar" value="{{ request('buscar') }}" placeholder="N.º, cliente o nombre para llamar" aria-label="Buscar">
    <button class="btn btn-outline-secondary">Filtrar</button>
</form>

<div class="row g-3 align-items-start">
    {{-- ===== Mostrador ===== --}}
    <div class="col-xl-7">
        <div class="panel">
            <div class="d-flex justify-content-between align-items-baseline mb-2">
                <div class="panel-titulo"><i class="bi bi-shop"></i> Mostrador <span class="cuenta-mini">{{ $mostrador->total() }}</span></div>
            </div>
            <div class="table-responsive"><table class="table align-middle tabla-pedidos">
                <thead><tr><th>#</th><th>Hora</th><th>Cliente</th><th class="num">Total</th><th>Estado</th><th class="num">Acciones</th></tr></thead>
                <tbody>
                @forelse ($mostrador as $p)
                    <tr>
                        <td><a href="{{ route('pedidos.nota', $p) }}">#{{ $p->id_pedido }}</a></td>
                        <td>{{ $p->fecha->format('H:i') }}</td>
                        <td>{{ $p->clienteTexto() }}<div class="small-muted">{{ $p->detalles->sum('cantidad') }} pizza(s)</div></td>
                        <td class="num">@bs($p->total)
                            @if ($p->estado !== 'anulado')<div>@if ($p->saldo() > 0)<span class="pill pill-debe">Debe @bs($p->saldo())</span>@else<span class="pill pill-ok">Pagado</span>@endif</div>@endif</td>
                        <td><span class="pill pill-{{ $p->estado }}">{{ $p->estadoTexto() }}</span></td>
                        <td class="num text-nowrap">
                            @if ($p->estado !== 'anulado' && $p->saldo() > 0)<a class="btn btn-sm btn-primary" href="{{ route('pagos.create', $p) }}">Cobrar</a>@endif
                            @if ($p->estado === 'listo')<form method="POST" action="{{ route('pedidos.entregar', $p) }}" class="d-inline">@csrf<button class="btn btn-sm btn-soft">Entregar</button></form>@endif
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('pedidos.nota', $p) }}">Nota</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted py-4 text-center">No hay pedidos de mostrador con esos filtros.</td></tr>
                @endforelse
                </tbody>
            </table></div>
            <div class="mt-2">{{ $mostrador->links() }}</div>
        </div>
    </div>

    {{-- ===== Web ===== --}}
    <div class="col-xl-5">
        <div class="panel">
            <div class="panel-titulo mb-2"><i class="bi bi-globe2"></i> Web (para recoger) <span class="cuenta-mini">{{ $web->count() }}</span>
                @if ($porConfirmar->isNotEmpty())<span class="pill pill-por_confirmar ms-1">{{ $porConfirmar->count() }} por confirmar</span>@endif</div>

            @foreach ($porConfirmar as $p)
                <article class="web-card">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div><span class="num">#{{ $p->id_pedido }}</span> <b>{{ $p->cliente->nombre }}</b>
                            <div class="small-muted"><i class="bi bi-telephone"></i> {{ $p->cliente->telefono }} · llegó {{ $p->fecha->format('H:i') }} (hace {{ $p->minutosEspera() }} min)</div></div>
                        <b style="font-size:18px">@bs($p->total)</b>
                    </div>
                    <ul class="mb-2 mt-2 ps-3">
                        @foreach ($p->detalles as $d)<li>{{ $d->cantidad }} × {{ $d->pizza->nombre }} <span class="small-muted">{{ mb_strtolower($d->tamano->nombre) }}</span></li>@endforeach
                    </ul>
                    <div class="d-flex gap-2 flex-wrap">
                        <form method="POST" action="{{ route('web.confirmar', $p) }}">@csrf<button class="btn btn-sm btn-primary"><i class="bi bi-check2-circle"></i> Confirmar</button></form>
                        <form method="POST" action="{{ route('pedidos.anular', $p) }}" class="d-flex gap-1" onsubmit="return confirm('¿Rechazar el pedido #{{ $p->id_pedido }}?')">@csrf
                            <select class="form-select form-select-sm" name="motivo" aria-label="Motivo del rechazo" style="width:auto">
                                <option>No hay stock de lo pedido</option><option>No se pudo confirmar con el cliente</option><option>Pedido duplicado o de prueba</option>
                            </select>
                            <button class="btn btn-sm btn-outline-secondary">Rechazar</button></form>
                    </div>
                </article>
            @endforeach

            <div class="web-lista">
                @forelse ($webAtendidos as $p)
                    <div class="web-fila">
                        <div class="d-flex justify-content-between gap-2">
                            <div><a href="{{ route('pedidos.nota', $p) }}">#{{ $p->id_pedido }}</a> · <b>{{ $p->cliente->nombre }}</b> <span class="small-muted">{{ $p->fecha->format('H:i') }}</span></div>
                            <b>@bs($p->total)</b>
                        </div>
                        <div class="d-flex justify-content-between align-items-center gap-2 mt-1 flex-wrap">
                            <div><span class="pill pill-{{ $p->estado }}">{{ $p->estado === 'listo' ? 'Listo para recoger' : $p->estadoTexto() }}</span>
                                @if ($p->estado !== 'anulado')@if ($p->saldo() > 0)<span class="pill pill-debe">Debe @bs($p->saldo())</span>@else<span class="pill pill-ok">Pagado</span>@endif @endif</div>
                            <div class="text-nowrap">
                                @if ($p->estado !== 'anulado' && $p->saldo() > 0)<a class="btn btn-sm btn-primary" href="{{ route('pagos.create', $p) }}">Cobrar</a>@endif
                                @if ($p->estado === 'listo')<form method="POST" action="{{ route('pedidos.entregar', $p) }}" class="d-inline">@csrf<button class="btn btn-sm btn-soft">Entregar</button></form>@endif
                                @if ($p->estado === 'listo' && $p->pagado() == 0)<form method="POST" action="{{ route('web.no-recogido', $p) }}" class="d-inline" onsubmit="return confirm('¿El cliente no pasó a recoger el pedido #{{ $p->id_pedido }}? Se anula con el motivo «No lo recogieron» y el stock no vuelve (la pizza ya está hecha).')">@csrf<button class="btn btn-sm btn-outline-secondary" title="El cliente nunca vino">No lo recogieron</button></form>@endif
                                <a class="btn btn-sm btn-outline-secondary" href="{{ route('pedidos.nota', $p) }}">Nota</a>
                            </div>
                        </div>
                    </div>
                @empty
                    @if ($porConfirmar->isEmpty())<p class="muted py-4 text-center mb-0">No hay pedidos web con esos filtros. Cuando un cliente pida desde la página, aparecerá aquí con aviso.</p>@endif
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
