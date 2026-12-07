@extends('layouts.app')
@section('titulo', 'Registrar compra')
@section('contenido')
@include('partials.volver', ['url' => route('ingredientes.index'), 'texto' => 'Volver a ingredientes'])
<div class="titulo"><div><h1>Registrar compra de «{{ $ingrediente->nombre }}»</h1>
    <p>Hoy hay @num($ingrediente->stock) {{ $ingrediente->unidad_medida }} (mínimo @num($ingrediente->stock_minimo)). Lo que registres se <b>suma</b> al stock.</p></div></div>
<div class="row g-3">
    <div class="col-lg-6">
        <form method="POST" action="{{ route('compras.store', $ingrediente) }}" class="panel">
            @csrf @unico
            <label class="form-label" for="cantidad">Cantidad comprada</label>
            <div class="input-group mb-3"><input class="form-control form-control-lg text-end" type="number" step="0.001" min="0.001" id="cantidad" name="cantidad" value="{{ old('cantidad') }}" required autofocus>
                <span class="input-group-text">{{ $ingrediente->unidad_medida }}</span></div>

            <label class="form-label" for="origen">¿Dónde se compró?</label>
            @php $sel = old('origen', $ingrediente->id_proveedor ? 'proveedor:' . $ingrediente->id_proveedor : 'otro'); @endphp
            <select class="form-select mb-2" id="origen" name="origen">
                @foreach ($proveedores as $p)
                    <option value="proveedor:{{ $p->id_proveedor }}" @selected($sel === 'proveedor:' . $p->id_proveedor)>{{ $p->nombre }}{{ $p->id_proveedor === $ingrediente->id_proveedor ? ' (habitual)' : '' }}</option>
                @endforeach
                <option value="otro" @selected($sel === 'otro')>Mercado u otro lugar…</option>
            </select>
            <div id="lugarBox" class="mb-3" @if ($sel !== 'otro') hidden @endif>
                <input class="form-control" id="lugar" name="lugar" maxlength="100" value="{{ old('lugar') }}" placeholder="Ej.: Mercado Yapacaní" aria-label="Lugar de compra">
            </div>

            <label class="form-label" for="costo">Costo total (Bs) <span class="small-muted">opcional</span></label>
            <input class="form-control mb-3" type="number" step="0.5" min="0" id="costo" name="costo" value="{{ old('costo') }}" placeholder="0.00">

            <button class="btn btn-primary w-100"><i class="bi bi-bag-check"></i> Registrar compra</button>
            <p class="small-muted mt-2 mb-0">Queda guardado quién la registró y cuándo.</p>
        </form>
    </div>
    <div class="col-lg-6">
        <div class="panel">
            <div class="panel-titulo mb-2">Últimas compras de {{ $ingrediente->nombre }}</div>
            @forelse ($ultimas as $c)
                <div class="d-flex justify-content-between py-2 border-bottom small"><span>{{ $c->fecha->format('d/m H:i') }} · {{ $c->dondeTexto() }}</span>
                    <span>+@num($c->cantidad) {{ $ingrediente->unidad_medida }} @if ($c->costo !== null)· @bs($c->costo)@endif</span></div>
            @empty
                <p class="muted mb-0">Todavía no hay compras registradas de este ingrediente.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
(() => {
    const o = document.getElementById('origen'), box = document.getElementById('lugarBox'), lugar = document.getElementById('lugar');
    const ver = () => { box.hidden = o.value !== 'otro'; lugar.required = o.value === 'otro'; if (!box.hidden) lugar.focus(); };
    o.addEventListener('change', ver); lugar.required = o.value === 'otro';
})();
</script>
@endpush
