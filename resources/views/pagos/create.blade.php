@extends('layouts.app')
@section('titulo', 'Cobrar pedido #' . $pedido->id_pedido)
@section('contenido')
@include('partials.volver', ['url' => route('pedidos.nota', $pedido), 'texto' => 'Volver a la nota del pedido'])
@php $saldo = $pedido->saldo(); @endphp
<div class="titulo"><div><h1>Cobrar pedido #{{ $pedido->id_pedido }}</h1><p>{{ $pedido->cliente->nombre }} · {{ $pedido->detalles->map(fn ($d) => $d->cantidad . '× ' . $d->descripcion())->implode(', ') }}</p></div></div>
@if (! $caja)
    <div class="alert alert-warning d-flex justify-content-between align-items-center"><span>Tu caja está cerrada. Ábrela para cobrar.</span><a class="btn btn-sm btn-primary" href="{{ route('caja.show') }}">Abrir caja</a></div>
@endif
<form method="POST" action="{{ route('pagos.store', $pedido) }}" class="panel" style="max-width:440px">
    @csrf @unico
    <div class="linea d-flex justify-content-between"><span class="muted">Total</span><span>@bs($pedido->total)</span></div>
    <div class="linea d-flex justify-content-between"><span class="muted">Pagado</span><span>@bs($pedido->pagado())</span></div>
    <div class="d-flex justify-content-between" style="font-size:22px;font-weight:700;border-top:1px solid var(--border);margin-top:6px;padding-top:8px"><span>Saldo</span><span>@bs($saldo)</span></div>
    <div class="metodos mt-3">
        <div><label class="form-label small mb-1" for="qr"><i class="bi bi-qr-code"></i> QR</label><input class="form-control" type="number" min="0" step="0.5" name="pagos[qr]" id="qr" placeholder="0.00"></div>
        <div><label class="form-label small mb-1" for="efectivo"><i class="bi bi-cash"></i> Efectivo recibido</label><input class="form-control" type="number" min="0" step="0.5" name="pagos[efectivo_recibido]" id="efectivo" placeholder="0.00"></div>
    </div>
    <p class="small-muted mt-1 mb-0">QR: revisa en el celular del cliente que el pago salió antes de registrarlo.</p>
    <div class="billetes"><button type="button" class="btn btn-sm btn-soft" data-b="exacto">Exacto</button>
        @foreach ([20, 50, 100, 200] as $b)<button type="button" class="btn btn-sm btn-outline-secondary" data-b="{{ $b }}">Bs {{ $b }}</button>@endforeach</div>
    <div id="estadoPago" class="cambio-box" hidden></div>
    <div id="errQr" class="small mt-1" style="color:var(--negative-ink)" hidden>El QR no puede pasar del saldo: no da cambio.</div>
    <button class="btn btn-primary btn-lg w-100 mt-3" id="btnCobrar" {{ $caja ? '' : 'disabled' }}>Registrar cobro</button>
</form>
@endsection
@push('scripts')
<script>
(() => {
    const saldo = {{ $saldo }}, hayCaja = {{ $caja ? 'true' : 'false' }};
    const bs = n => 'Bs ' + (Math.round(n * 100) / 100).toFixed(2);
    const $ = s => document.querySelector(s);
    function calc() {
        const qr = parseFloat($('#qr').value) || 0, tr = 0, ef = parseFloat($('#efectivo').value) || 0;
        const excede = qr + tr > saldo + 0.001;
        $('#errQr').hidden = !excede;
        const resto = Math.max(0, saldo - qr - tr), aplicado = Math.min(ef, resto), cambio = Math.max(0, ef - resto);
        const queda = Math.round((resto - aplicado) * 100) / 100, box = $('#estadoPago');
        $('#btnCobrar').disabled = !hayCaja || excede || (qr + tr + ef) <= 0;
        if (qr + tr + ef <= 0) { box.hidden = true; return; }
        box.hidden = false;
        box.className = 'cambio-box ' + (queda > 0 ? 'debe' : 'pagado');
        box.innerHTML = queda > 0 ? `Pago parcial: queda<div class="grande">${bs(queda)}</div>` : `Pagado<div class="grande">Cambio ${bs(cambio)}</div>`;
    }
    document.querySelectorAll('[data-b]').forEach(b => b.addEventListener('click', () => {
        const qr = parseFloat($('#qr').value) || 0, tr = 0;
        $('#efectivo').value = b.dataset.b === 'exacto' ? Math.max(0, saldo - qr - tr).toFixed(2) : b.dataset.b; calc();
    }));
    ['#qr', '#efectivo'].forEach(s => $(s).addEventListener('input', calc));
    calc();
})();
</script>
@endpush
