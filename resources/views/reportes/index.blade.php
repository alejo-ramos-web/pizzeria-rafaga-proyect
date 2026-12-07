@extends('layouts.app')
@section('titulo', 'Reportes')
@section('contenido')
<div class="titulo">
    <div><h1>Reportes</h1><p>Del {{ $desde->format('d/m/Y') }} al {{ $hasta->format('d/m/Y') }} · no incluye pedidos anulados ni web sin confirmar</p></div>
    <form class="d-flex gap-2 align-items-end no-print" method="GET">
        <div><label class="form-label small" for="desde">Desde</label><input type="date" class="form-control" id="desde" name="desde" value="{{ $desde->format('Y-m-d') }}"></div>
        <div><label class="form-label small" for="hasta">Hasta</label><input type="date" class="form-control" id="hasta" name="hasta" value="{{ $hasta->format('Y-m-d') }}"></div>
        <button class="btn btn-outline-secondary">Ver</button>
        <button type="button" class="btn btn-outline-secondary" onclick="window.print()" title="Imprimir"><i class="bi bi-printer"></i></button>
    </form>
</div>
@php $top = $masVendidas->first(); $totalPedidos = array_sum($porOrigen); @endphp
<div class="kpis">
    <div><div class="lbl">Ventas del periodo</div><div class="val">@bs($ventas['total'])</div><div class="cap">{{ count($porDia) }} días</div></div>
    <div><div class="lbl">Pedidos</div><div class="val">{{ $ventas['pedidos'] }}</div><div class="cap">{{ $porOrigen['web'] }} por la página ({{ $totalPedidos ? round($porOrigen['web'] / $totalPedidos * 100) : 0 }} %)</div></div>
    <div><div class="lbl">Ticket promedio</div><div class="val">@bs($ventas['ticket'])</div><div class="cap">por pedido</div></div>
    <div><div class="lbl">Más vendida</div><div class="val chico">{{ $top['pizza'] ?? '—' }}</div><div class="cap">{{ $top ? $top['unidades'] . ' unidades' : 'sin ventas' }}</div></div>
</div>
<div class="row g-3">
    <div class="col-lg-8"><div class="panel h-100"><div class="panel-titulo">Ventas por día</div><div class="small-muted mb-2">Bs por día · el último día en rojo fuerte</div>
        <div style="height:260px"><canvas id="gDias" role="img" aria-label="Ventas por día"></canvas></div></div></div>
    <div class="col-lg-4"><div class="panel h-100"><div class="panel-titulo">Por método de pago</div><div class="small-muted mb-2">Bs cobrados (las devoluciones restan)</div>
        <div style="height:260px"><canvas id="gMetodo" role="img" aria-label="Cobros por método"></canvas></div></div></div>

    <div class="col-lg-6"><div class="panel h-100"><div class="panel-titulo">Pizzas más vendidas</div><div class="small-muted mb-2">Unidades en el periodo</div>
        @if ($masVendidas->isEmpty())<p class="muted">Sin ventas en el periodo.</p>@else
        <div style="height:{{ 40 + $masVendidas->count() * 34 }}px"><canvas id="gRanking" role="img" aria-label="Ranking de pizzas"></canvas></div>
        <table class="table mt-2"><thead><tr><th>Pizza</th><th class="num">Pers.</th><th class="num">Med.</th><th class="num">Fam.</th><th class="num">Importe</th></tr></thead>
            @foreach ($masVendidas as $f)<tr><td>{{ $f['pizza'] }}</td>
                @foreach (array_keys($porTamano) as $t)<td class="num">{{ $f['porTamano'][$t] ?? 0 }}</td>@endforeach
                <td class="num">@bs($f['importe'])</td></tr>@endforeach
        </table>@endif
    </div></div>
    <div class="col-lg-3"><div class="panel h-100"><div class="panel-titulo">Por tamaño</div><div class="small-muted mb-2">Unidades vendidas</div>
        <div style="height:240px"><canvas id="gTamano" role="img" aria-label="Unidades por tamaño"></canvas></div></div></div>
    <div class="col-lg-3"><div class="panel h-100"><div class="panel-titulo">Mostrador o web</div><div class="small-muted mb-2">Pedidos por origen</div>
        <div style="height:240px"><canvas id="gOrigen" role="img" aria-label="Pedidos por origen"></canvas></div></div></div>

    <div class="col-lg-6"><div class="panel h-100"><div class="panel-titulo">Mejores clientes</div><div class="small-muted mb-2">Los 3 clientes registrados que más consumieron · 1 punto por visita</div>
        @forelse ($mejoresClientes as $i => $m)
            <div class="top-cli">
                <span class="lugar l{{ $i + 1 }}">{{ $i + 1 }}</span>
                <div class="flex-fill"><b>{{ $m['cliente']->nombre }}</b><div class="small-muted">{{ $m['cliente']->telefono ?? 'sin teléfono' }} · {{ $m['visitas'] }} visita(s) en el periodo</div></div>
                <div class="text-end"><b>@bs($m['consumo'])</b><div><span class="pill pill-puntos"><i class="bi bi-star-fill"></i> {{ $m['cliente']->puntos() }} puntos</span></div></div>
            </div>
        @empty
            <p class="muted mb-0">Ningún cliente registrado compró en este periodo.</p>
        @endforelse
    </div></div>
    <div class="col-lg-6"><div class="panel h-100"><div class="panel-titulo mb-2">Stock bajo (≤ mínimo)</div>
        <table class="table"><thead><tr><th>Ingrediente</th><th class="num">Stock</th><th class="num">Mín.</th></tr></thead>
        @forelse ($stockBajo as $i)<tr><td>{{ $i->nombre }}<div class="small-muted">{{ $i->proveedor?->nombre ?? '—' }}</div></td><td class="num" style="color:var(--warning);font-weight:600">@num($i->stock) {{ $i->unidad_medida }}</td><td class="num">@num($i->stock_minimo)</td></tr>
        @empty<tr><td colspan="3" class="muted">Todo el stock está sobre el mínimo.</td></tr>@endforelse</table></div></div>
    <div class="col-12"><div class="panel">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
            <div><div class="panel-titulo">Gasto en compras</div><div class="small-muted">{{ $compras['cantidad'] }} compra(s) en el periodo · solo suma las que tienen costo registrado</div></div>
            <div class="text-end"><div class="val-grande">@bs($compras['total'])</div>
                <a class="small no-print" href="{{ route('compras.index', ['desde' => $desde->format('Y-m-d'), 'hasta' => $hasta->format('Y-m-d')]) }}">Ver historial de compras</a></div>
        </div>
        @if ($compras['porLugar']->isEmpty())<p class="muted mb-0">No se registraron compras en este periodo.</p>@else
        <div class="table-responsive"><table class="table mb-0"><thead><tr><th>Dónde se compró</th><th class="num">Compras</th><th class="num">Gasto</th></tr></thead>
            @foreach ($compras['porLugar'] as $l)<tr><td>{{ $l['lugar'] }}</td><td class="num">{{ $l['compras'] }}</td><td class="num">@bs($l['gasto'])</td></tr>@endforeach
        </table></div>@endif
    </div></div>
    <div class="col-12"><div class="panel"><div class="panel-titulo mb-2">Cierres de caja</div>@include('caja._cierres', ['cajas' => $cierres, 'conEmpleado' => true])</div></div>
</div>
@endsection
@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.js') }}"></script>
<script src="{{ asset('js/graficos.js') }}"></script>
<script>
(() => {
    const dias = @json($porDia), claves = Object.keys(dias);
    graficoBarras('gDias', claves.map(d => d.slice(8, 10) + '/' + d.slice(5, 7)), Object.values(dias), claves.map((_, i) => i === claves.length - 1));
    const metodo = @json($porMetodo);
    graficoDona('gMetodo', ['Efectivo', 'QR'], [metodo.efectivo, metodo.qr], ['#b5372a', '#f0b3a8'], 'Bs');
    const tam = @json($porTamano);
    graficoDona('gTamano', Object.keys(tam), Object.values(tam), ['#f7d9d3', '#e07a69', '#9c2e23'], 'pizzas');
    const origen = @json($porOrigen);
    graficoDona('gOrigen', ['Mostrador', 'Web'], [origen.mostrador, origen.web], ['#b5372a', '#7d93c9'], 'pedidos');
    @if ($masVendidas->isNotEmpty())
    graficoRanking('gRanking', @json($masVendidas->pluck('pizza')), @json($masVendidas->pluck('unidades')));
    @endif
})();
</script>
@endpush
