@extends('layouts.publico')
@section('titulo', 'Menú y pedidos')
@section('estado-top')
    @if ($abierto)<span class="pill pill-ok"><i class="bi bi-circle-fill" style="font-size:8px"></i> Abierto ahora</span>
    @else<span class="pill pill-entregado"><i class="bi bi-moon"></i> Cerrado</span>@endif
@endsection
@section('contenido')
<section class="hero2">
    <div>
        <h1>Pizza al horno,<br>en ráfagas.</h1>
        <p class="bajada">Pide aquí y recógela caliente en {{ config('rafaga.direccion') }}. Pagas al recoger, con QR o efectivo.</p>
        <ul class="datos">
            <li><i class="bi bi-clock"></i> {{ config('rafaga.horario') }}</li>
            <li><i class="bi bi-geo-alt"></i> {{ config('rafaga.direccion') }} · solo para recoger</li>
        </ul>
        <div class="d-flex gap-2 flex-wrap">
            <a href="#menu" class="btn btn-primary btn-lg">Ver el menú y pedir</a>
            <a href="#consulta" class="btn btn-outline-secondary btn-lg">¿Dónde está mi pedido?</a>
        </div>
    </div>
    <div class="hero-foto"><img src="{{ asset('img/pizzas/rafaga-de-la-casa.jpg') }}" alt="Pizza Ráfaga de la casa: pepperoni, chorizo, pimiento y cebolla"></div>
</section>

@unless ($abierto)
    <div class="alert alert-warning"><i class="bi bi-moon"></i> Ahora estamos <b>cerrados</b>: puedes ver el menú, pero los pedidos en línea se reciben en nuestro horario ({{ config('rafaga.horario') }}).</div>
@endunless

<div class="tienda" id="menu">
    <div>
        @foreach ($categorias as $cat)
            @continue($cat->pizzas->isEmpty())
            <h2 class="cat-titulo">{{ $cat->nombre_categoria }} <span>{{ $cat->descripcion }}</span></h2>
            <div class="carta2">
                @foreach ($cat->pizzas as $p)
                    @php $agotada = $p->agotadaHoy() || collect($p->disponible)->max('alcanza') === 0; @endphp
                    <article class="plato2 {{ $agotada ? 'agotada' : '' }}" data-pizza="{{ $p->id_pizza }}" data-nombre="{{ $p->nombre }}">
                        <div class="foto"><img src="{{ $p->imagenUrl() }}" alt="Pizza {{ $p->nombre }}" loading="lazy">
                            @if ($agotada)<span class="sello">Agotada por hoy</span>@endif</div>
                        <div class="cuerpo">
                            <h3>{{ $p->nombre }}</h3>
                            <p class="ing">{{ $p->ingredientes->pluck('nombre')->implode(', ') }}</p>
                            <div class="tams" role="radiogroup" aria-label="Tamaño de {{ $p->nombre }}">
                                @foreach ($p->disponible as $idT => $d)
                                    <label class="tam2 {{ $d['alcanza'] === 0 ? 'off' : '' }}">
                                        <input type="radio" name="t{{ $p->id_pizza }}" value="{{ $idT }}" data-precio="{{ $d['precio'] }}" data-tnombre="{{ $d['tamano']->nombre }}" data-max="{{ min(10, $d['alcanza']) }}"
                                               @disabled($d['alcanza'] === 0) @checked($loop->index === 1 && $d['alcanza'] > 0)>
                                        <span><b>{{ $d['tamano']->nombre }}</b> {{ $d['tamano']->diametro_cm }} cm<br><span class="pr">@bs($d['precio'])</span>@if ($d['alcanza'] === 0)<br><small>agotada</small>@endif</span>
                                    </label>
                                @endforeach
                            </div>
                            <button type="button" class="btn btn-soft w-100 agregar" @disabled($agotada || ! $abierto)>
                                <i class="bi bi-bag-plus"></i> {{ $abierto ? 'Agregar al pedido' : 'Cerrado ahora' }}</button>
                        </div>
                    </article>
                @endforeach
            </div>
        @endforeach
    </div>

    <aside class="lado">
        <form method="POST" action="{{ route('pedir') }}" class="panel carrito" id="carrito">
            @csrf @unico
            <div class="panel-titulo"><i class="bi bi-bag"></i> Tu pedido</div>
            <p class="small-muted mb-2">Para recoger en el local · pagas al recoger</p>
            <div id="lista"><p class="muted mb-0">Todavía no agregaste pizzas.</p></div>
            <div id="ocultos"></div>
            <div class="total"><span>Total</span><span id="total">Bs 0.00</span></div>
            <div class="mt-3">
                <label class="form-label" for="nombre">Tu nombre</label>
                <input class="form-control mb-2 @error('nombre') is-invalid @enderror" id="nombre" name="nombre" value="{{ $errors->has('consulta') ? '' : old('nombre') }}" maxlength="100" required autocomplete="name">
                <label class="form-label" for="telefono">Teléfono / WhatsApp</label>
                <input class="form-control @error('telefono') is-invalid @enderror" id="telefono" name="telefono" value="{{ $errors->has('consulta') ? '' : old('telefono') }}" maxlength="20" required inputmode="tel" autocomplete="tel" placeholder="7xxx-xxxx">
                <div class="small-muted mt-1">Con este número sigues tu pedido y te llamamos si hace falta.</div>
            </div>
            <button class="btn btn-primary btn-lg w-100 mt-3" id="enviar" disabled>{{ $abierto ? 'Enviar pedido' : 'Estamos cerrados' }}</button>
        </form>

        <form method="POST" action="{{ route('consulta') }}" class="panel" id="consulta">
            @csrf
            <div class="panel-titulo">¿Dónde está mi pedido?</div>
            <p class="small-muted">El número está en tu nota de venta o en la confirmación.</p>
            @error('consulta')<div class="alert alert-danger py-2 small" role="alert"><i class="bi bi-x-circle"></i> {{ $message }}</div>@enderror
            <div class="row g-2">
                <div class="col-5"><label class="form-label small" for="numero">N.º de pedido</label><input class="form-control" id="numero" name="numero" inputmode="numeric" value="{{ old('numero') }}" required></div>
                <div class="col-7"><label class="form-label small" for="tel2">Teléfono</label><input class="form-control" id="tel2" name="telefono" inputmode="tel" value="{{ $errors->has('consulta') ? old('telefono') : '' }}" required></div>
            </div>
            <button class="btn btn-outline-secondary w-100 mt-2">Consultar</button>
        </form>
    </aside>
</div>
<a href="#carrito" class="barra-carrito" id="barraCarrito" hidden><span><i class="bi bi-bag"></i> <b id="bcCuenta">0 pizzas</b></span><span>Ver pedido · <b id="bcTotal">Bs 0.00</b></span></a>
@endsection
@push('scripts')
<script>
(() => {
    const abierto = {{ $abierto ? 'true' : 'false' }};
    const bs = n => 'Bs ' + (Math.round(n * 100) / 100).toFixed(2);
    const carrito = new Map();   // "pizza-tamaño" => {nombre, tnombre, precio, max, q}
    const $ = s => document.querySelector(s);

    const previo = @json(old('items', []));
    Object.entries(previo).forEach(([p, ts]) => Object.entries(ts).forEach(([t, q]) => {
        const r = document.querySelector(`input[name="t${p}"][value="${t}"]`);
        if (r && +q > 0) carrito.set(p + '-' + t, { nombre: r.closest('article').dataset.nombre, tnombre: r.dataset.tnombre, precio: +r.dataset.precio, max: +r.dataset.max, q: +q });
    }));

    function dibujar() {
        let total = 0, n = 0, html = '', ocultos = '';
        carrito.forEach((it, k) => {
            total += it.q * it.precio; n += it.q;
            const [p, t] = k.split('-');
            html += `<div class="item"><div><div class="n">${it.nombre}</div><div class="t">${it.tnombre} · ${bs(it.precio)}</div></div>
              <div class="text-end"><div class="mini"><button type="button" data-k="${k}" data-d="-1" aria-label="Quitar una">−</button><b>${it.q}</b>
              <button type="button" data-k="${k}" data-d="1" aria-label="Agregar una" ${it.q >= it.max ? 'disabled' : ''}>+</button></div><div class="t mt-1">${bs(it.q * it.precio)}</div></div></div>`;
            ocultos += `<input type="hidden" name="items[${p}][${t}]" value="${it.q}">`;
        });
        $('#lista').innerHTML = html || '<p class="muted mb-0">Todavía no agregaste pizzas.</p>';
        $('#ocultos').innerHTML = ocultos;
        $('#total').textContent = bs(total);
        $('#enviar').disabled = !abierto || n === 0;
        $('#bcCuenta').textContent = n === 1 ? '1 pizza' : n + ' pizzas'; $('#bcTotal').textContent = bs(total);
        $('#barraCarrito').hidden = n === 0;
    }

    document.querySelectorAll('.plato2 .agregar').forEach(b => b.addEventListener('click', () => {
        const art = b.closest('article'), r = art.querySelector('input[type=radio]:checked');
        if (!r) { art.querySelector('.tams').classList.add('pide'); setTimeout(() => art.querySelector('.tams').classList.remove('pide'), 700); return; }
        const k = art.dataset.pizza + '-' + r.value;
        const it = carrito.get(k) || { nombre: art.dataset.nombre, tnombre: r.dataset.tnombre, precio: +r.dataset.precio, max: +r.dataset.max, q: 0 };
        if (it.q >= it.max) return;
        it.q++; carrito.set(k, it); dibujar();
        b.innerHTML = '<i class="bi bi-check2"></i> Agregada'; setTimeout(() => b.innerHTML = '<i class="bi bi-bag-plus"></i> Agregar al pedido', 900);
    }));
    // Enter en nombre o teléfono no envía el pedido: hay que pulsar «Enviar pedido»
    $('#carrito').addEventListener('keydown', e => {
        if (e.key !== 'Enter' || e.target.tagName !== 'INPUT') return;
        e.preventDefault();
        if (e.target.id === 'nombre') $('#telefono').focus();
    });
    $('#lista').addEventListener('click', e => {
        const b = e.target.closest('button[data-k]'); if (!b) return;
        const it = carrito.get(b.dataset.k); it.q += parseInt(b.dataset.d, 10);
        it.q <= 0 ? carrito.delete(b.dataset.k) : (it.q = Math.min(it.q, it.max));
        dibujar();
    });
    dibujar();
})();
</script>
@endpush
