@extends('layouts.app')
@section('titulo', 'Resumen')
@section('contenido')
<div class="titulo">
    <div><h1>Resumen del día</h1><p>{{ now()->translatedFormat('l j \d\e F') }}</p></div>
    <a href="{{ route('pedidos.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Nuevo pedido</a>
</div>
@if ($webPorConfirmar)
    <div class="aviso-banda"><span><i class="bi bi-globe2"></i> <b>{{ $webPorConfirmar }}</b> pedido(s) web esperando confirmación.</span>
        <a href="{{ route('pedidos.index') }}" class="btn btn-sm btn-primary">Revisar</a></div>
@endif
<div class="kpis cinco">
    <div><div class="lbl">Ventas</div><div class="val">@bs($ventas['total'])</div><div class="cap">{{ $ventas['pedidos'] }} pedidos hoy</div></div>
    <div><div class="lbl">Ticket promedio</div><div class="val">@bs($ventas['ticket'])</div><div class="cap">por pedido</div></div>
    <div><div class="lbl">Por cobrar</div><div class="val" style="{{ $porCobrar['total'] > 0 ? 'color:var(--accent)' : '' }}">@bs($porCobrar['total'])</div><div class="cap">{{ $porCobrar['pedidos'] }} pedido(s) con saldo</div></div>
    <div><div class="lbl">En cocina</div><div class="val">{{ $enCocina->sum() }}</div><div class="cap">{{ $enCocina['nuevo'] ?? 0 }} nuevos · {{ $enCocina['en_horno'] ?? 0 }} en horno · {{ $enCocina['listo'] ?? 0 }} listos</div></div>
    <div><div class="lbl">Más vendida hoy</div>
        @if ($masVendida)
            <div class="val chico">{{ $masVendida['pizza'] }}</div>
            <div class="cap">{{ $masVendida['unidades'] }} unid. · {{ collect($masVendida['porTamano'])->map(fn ($u, $t) => mb_substr($t, 0, 1) . ' ' . $u)->implode(' · ') }}</div>
        @else
            <div class="val chico muted">—</div><div class="cap">todavía sin ventas</div>
        @endif
    </div>
</div>
<div class="row g-3">
    <div class="col-lg-8">
        <div class="panel">
            <div class="d-flex justify-content-between align-items-baseline">
                <div><div class="panel-titulo">Ventas por hora</div><div class="small-muted">Bs por hora · la barra fuerte es la hora en curso</div></div>
                <div class="small-muted">Total hoy <b style="color:var(--text)">@bs($ventas['total'])</b></div>
            </div>
            <div style="height:220px" class="mt-2"><canvas id="gHoras" aria-label="Ventas por hora de hoy" role="img"></canvas></div>
        </div>
        <div class="panel">
            <div class="panel-titulo mb-2">Últimos pedidos</div>
            <table class="table">
                @foreach ($ultimos as $p)
                    <tr>
                        <td style="width:60px"><a href="{{ route('pedidos.nota', $p) }}">#{{ $p->id_pedido }}</a></td>
                        <td>{{ $p->clienteTexto() }} @if ($p->esWeb())<span class="pill pill-web ms-1">web</span>@endif</td>
                        <td class="small-muted">{{ $p->fecha->format('d/m H:i') }}</td>
                        <td class="num">@bs($p->total)</td>
                        <td class="num">@if (! in_array($p->estado, ['anulado', 'por_confirmar']) && $p->saldo() > 0)<span class="pill pill-debe">Debe @bs($p->saldo())</span>@else<span class="pill pill-{{ $p->estado }}">{{ $p->estadoTexto() }}</span>@endif</td>
                    </tr>
                @endforeach
            </table>
            <a href="{{ route('pedidos.index') }}" class="btn btn-sm btn-outline-secondary mt-3">Ver todos</a>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="panel">
            <div class="panel-titulo">Alcanza para</div>
            <div class="small-muted mb-2">Pizzas que salen con el stock y las masas de hoy</div>
            <div class="alc-fila" style="padding-top:0"><span></span><span class="alc-cab">Pers.</span><span class="alc-cab">Med.</span><span class="alc-cab">Fam.</span></div>
            @foreach ($alcanza as $a)
                <div class="alc-fila">
                    <span>{{ $a['pizza']->nombre }}</span>
                    @foreach ($a['tamanos'] as $t)
                        <span class="c {{ $t['alcanza'] === 0 ? 'cero' : ($t['alcanza'] <= 3 ? 'poco' : '') }}" title="{{ $t['tamano']->nombre }}">{{ $t['alcanza'] }}</span>
                    @endforeach
                </div>
            @endforeach
        </div>
        @if ($stockBajo->isNotEmpty())
            <div class="panel">
                <div class="panel-titulo mb-1" style="color:var(--warning)"><i class="bi bi-exclamation-triangle"></i> Stock bajo</div>
                @foreach ($stockBajo as $i)
                    <div class="small py-1 d-flex justify-content-between align-items-center gap-2"><span>{{ $i->nombre }}: quedan @num($i->stock) {{ $i->unidad_medida }} (mínimo @num($i->stock_minimo)). @if ($i->proveedor) Pedir a {{ $i->proveedor->nombre }}.@endif</span>
                        <a href="{{ route('compras.create', $i) }}" class="btn btn-sm btn-soft text-nowrap">Registrar compra</a></div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
@push('scripts')
<script src="{{ asset('vendor/chartjs/chart.umd.js') }}"></script>
<script src="{{ asset('js/graficos.js') }}"></script>
<script>
(() => {
    const datos = @json($porHora), ahora = {{ (int) now()->format('G') }};
    const horas = Object.keys(datos).map(Number);
    graficoBarras('gHoras', horas.map(h => h + 'h'), Object.values(datos), horas.map(h => h === ahora));
})();
</script>
@endpush
