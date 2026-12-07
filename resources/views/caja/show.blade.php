@extends('layouts.app')
@section('titulo', 'Caja')
@section('contenido')
<div class="titulo"><div><h1>Caja</h1><p>{{ $caja ? 'Abierta desde ' . $caja->fecha_apertura->translatedFormat('j \d\e F, H:i') : 'Cerrada' }}</p></div></div>
@if (! $caja)
    <div class="row g-3">
        <div class="col-lg-5">
            <form method="POST" action="{{ route('caja.abrir') }}" class="panel">
                @csrf
                <div class="panel-titulo">Abrir caja</div>
                <p class="muted">Cuenta el efectivo con el que empiezas (monedas y billetes juntos).</p>
                <label class="form-label" for="monto_inicial">Monto inicial (Bs)</label>
                <input class="form-control form-control-lg mb-3" type="number" min="0" step="0.5" id="monto_inicial" name="monto_inicial" value="{{ old('monto_inicial', 140) }}" required>
                <button class="btn btn-primary w-100">Abrir caja</button>
            </form>
        </div>
        <div class="col-lg-7">
            <div class="panel">
                <div class="panel-titulo mb-2">Mis últimos cierres</div>
                @include('caja._cierres', ['cajas' => $ultimas])
            </div>
        </div>
    </div>
@else
    @php $t = $resumen['totales']; @endphp
    <div class="kpis">
        <div><div class="lbl">Monto inicial</div><div class="val">@bs($resumen['inicial'])</div><div class="cap">con el que se abrió</div></div>
        <div><div class="lbl">Efectivo cobrado</div><div class="val">@bs($t['efectivo'])</div><div class="cap">ya descontado el cambio</div></div>
        <div><div class="lbl">Cobrado por QR</div><div class="val">@bs($t['qr'])</div><div class="cap">no está en el cajón</div></div>
        <div><div class="lbl">Esperado en el cajón</div><div class="val" style="color:var(--accent)">@bs($resumen['esperado'])</div><div class="cap">inicial + efectivo</div></div>
    </div>
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="panel">
                <div class="panel-titulo mb-2">Movimientos de esta caja</div>
                <table class="table">
                    <thead><tr><th>Hora</th><th>Pedido</th><th>Método</th><th class="num">Monto</th><th class="num">Recibido / cambio</th></tr></thead>
                    @forelse ($movimientos as $m)
                        <tr>
                            <td>{{ $m->fecha_pago->format('H:i') }}</td>
                            <td><a href="{{ route('pedidos.nota', $m->id_pedido) }}">#{{ $m->id_pedido }}</a> <span class="small-muted">{{ $m->pedido->cliente->nombre }}</span></td>
                            <td>{{ $m->monto < 0 ? 'Devolución ' : '' }}{{ $m->metodoTexto() }}</td>
                            <td class="num">@bs($m->monto)</td>
                            <td class="num small-muted">@if ($m->monto_recibido)@bs($m->monto_recibido) / @bs($m->cambio())@else—@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="muted text-center py-3">Todavía no hay cobros en esta caja.</td></tr>
                    @endforelse
                </table>
            </div>
        </div>
        <div class="col-lg-5">
            <form method="POST" action="{{ route('caja.cerrar') }}" class="panel" onsubmit="return confirm('¿Cerrar la caja? Después no podrás cobrar con ella.')">
                @csrf
                <div class="panel-titulo">Cerrar caja (arqueo)</div>
                <p class="muted">Cuenta todo el efectivo del cajón y escribe el total.</p>
                <label class="form-label" for="monto_contado">Efectivo contado (Bs)</label>
                <input class="form-control form-control-lg" type="number" min="0" step="0.5" id="monto_contado" name="monto_contado" value="{{ old('monto_contado') }}" required>
                <div id="dif" class="cambio-box" hidden></div>
                <label class="form-label mt-3" for="observacion">Observación <span class="small-muted">(obligatoria si no cuadra)</span></label>
                <input class="form-control mb-3" id="observacion" name="observacion" value="{{ old('observacion') }}" maxlength="255">
                @if ($pendientes['porCobrar']['pedidos'] > 0 || $pendientes['web'] > 0)
                    <div class="alert alert-warning small mb-2">
                        <b><i class="bi bi-exclamation-triangle"></i> Antes de cerrar:</b>
                        <ul class="mb-1 ps-3">
                            @if ($pendientes['porCobrar']['pedidos'] > 0)<li>{{ $pendientes['porCobrar']['pedidos'] }} pedido(s) con saldo por cobrar (@bs($pendientes['porCobrar']['total']))</li>@endif
                            @if ($pendientes['web'] > 0)<li>{{ $pendientes['web'] }} pedido(s) web esperando confirmación</li>@endif
                        </ul>
                        <a href="{{ route('pedidos.index') }}">Ver pedidos</a>
                        <div class="form-check mt-2"><input class="form-check-input" type="checkbox" id="cerrar_igual" name="cerrar_igual" value="1" required>
                            <label class="form-check-label" for="cerrar_igual">Entiendo, cerrar igual</label></div>
                    </div>
                @endif
                <button class="btn btn-primary w-100">Cerrar caja</button>
            </form>
        </div>
    </div>
    @push('scripts')
    <script>
    (() => {
        const esperado = {{ $resumen['esperado'] }}, i = document.getElementById('monto_contado'), box = document.getElementById('dif');
        const bs = n => 'Bs ' + Math.abs(n).toFixed(2);
        i.addEventListener('input', () => {
            if (i.value === '') { box.hidden = true; return; }
            const d = Math.round((parseFloat(i.value) - esperado) * 100) / 100;
            box.hidden = false;
            box.className = 'cambio-box ' + (d === 0 ? 'pagado' : 'debe');
            box.innerHTML = d === 0 ? 'Cuadra exacto' : (d < 0 ? 'Faltante' : 'Sobrante') + `<div class="grande">${bs(d)}</div>`;
        });
    })();
    </script>
    @endpush
@endif
@endsection
