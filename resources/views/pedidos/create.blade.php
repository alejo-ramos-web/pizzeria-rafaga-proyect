@extends('layouts.app')
@section('titulo', 'Nuevo pedido')
@section('contenido')
<div class="titulo">
    <div><h1>Nuevo pedido</h1><p>1) Arma el pedido tocando el tamaño · 2) Continúa al cobro.</p></div>
    @if ($caja)<span class="pill pill-ok"><i class="bi bi-cash-coin"></i> Caja abierta desde {{ $caja->fecha_apertura->format('H:i') }}</span>@endif
</div>
@if (! $caja)
    <div class="alert alert-warning d-flex justify-content-between align-items-center">
        <span><i class="bi bi-lock"></i> Tu caja está cerrada. Ábrela para poder vender y cobrar.</span>
        <a href="{{ route('caja.show') }}" class="btn btn-sm btn-primary">Abrir caja</a>
    </div>
@endif

{{-- formularios de "agotada hoy" (fuera del formulario del pedido) --}}
@foreach ($pizzas as $p)
    <form method="POST" action="{{ route('pizzas.agotada', $p) }}" id="agotar{{ $p->id_pizza }}"
          onsubmit="return confirm('{{ $p->agotadaHoy() ? '¿Volver a ofrecer' : '¿Marcar como agotada hoy' }} la {{ $p->nombre }}?')">@csrf</form>
@endforeach

<form method="POST" action="{{ route('pedidos.store') }}" id="formPedido" class="pos2">
    @csrf @unico
    <div>
        <div class="cats" role="group" aria-label="Filtrar por categoría">
            <button type="button" class="on" data-cat="">Todas</button>
            @foreach ($pizzas->pluck('categoria.nombre_categoria')->unique() as $cat)
                <button type="button" data-cat="{{ $cat }}">{{ $cat }}</button>
            @endforeach
        </div>
        <div class="grid-pz2">
            @foreach ($pizzas as $p)
                @php $agotada = $p->agotadaHoy(); $sinStock = collect($p->disponible)->max('alcanza') === 0; @endphp
                <div class="pz2 {{ $agotada || $sinStock ? 'apagada' : '' }}" data-cat="{{ $p->categoria->nombre_categoria }}">
                    <div class="cab">
                        <img src="{{ $p->imagenUrl() }}" alt="" loading="lazy">
                        <div class="min-w-0">
                            <div class="nombre">{{ $p->nombre }}</div>
                            <div class="ing" title="{{ $p->ingredientes->pluck('nombre')->implode(', ') }}">{{ $p->ingredientes->pluck('nombre')->implode(', ') }}</div>
                            @if ($agotada)<span class="pill pill-anulado">Agotada hoy</span>@elseif ($sinStock)<span class="pill pill-debe">Sin stock</span>@endif
                        </div>
                    </div>
                    <div class="tams3">
                        @foreach ($p->disponible as $idT => $d)
                            @php $q = $d['alcanza']; @endphp
                            <button type="button" class="tam3" data-pizza="{{ $p->id_pizza }}" data-tam="{{ $idT }}" data-nombre="{{ $p->nombre }}"
                                    data-tnombre="{{ $d['tamano']->nombre }}" data-precio="{{ $d['precio'] }}" data-max="{{ $q }}"
                                    aria-label="Agregar {{ $p->nombre }} {{ $d['tamano']->nombre }}, {{ number_format($d['precio'], 2) }} bolivianos" @disabled($q === 0)>
                                <span class="globo" hidden>×0</span>
                                <span class="t">{{ $d['tamano']->nombre }}</span>
                                <span class="p">Bs {{ number_format($d['precio'], 2) }}</span>
                                <span class="q {{ $q > 0 && $q <= 3 ? 'poco' : '' }}">{{ $q === 0 ? 'no hay' : 'quedan ' . $q }}</span>
                            </button>
                        @endforeach
                    </div>
                    <button type="submit" form="agotar{{ $p->id_pizza }}" class="link-agotar" title="Para cuando no se puede preparar aunque el stock diga que hay">
                        <i class="bi bi-slash-circle"></i> {{ $agotada ? 'Volver a ofrecer' : 'Marcar agotada hoy' }}</button>
                </div>
            @endforeach
        </div>
    </div>

    <aside class="panel caja2">
        {{-- ========== Paso 1: el pedido ========== --}}
        <section id="paso1" class="paso-panel">
            <div class="cab2">
                <div><span class="paso-n">1</span> <b>Pedido</b> <span class="small-muted" id="cuenta">0 pizzas</span></div>
                <button type="button" class="btn btn-sm btn-link p-0" id="vaciar" hidden>Vaciar</button>
            </div>
            <div class="lista2" id="lineas" aria-live="polite"></div>
            <div class="pie2">
                <div class="total"><span>Total</span><span id="total1">Bs 0.00</span></div>
                <button type="button" class="btn btn-primary btn-lg w-100 mt-2" id="aCobro" disabled>Continuar al cobro <i class="bi bi-arrow-right"></i></button>
            </div>
        </section>

        {{-- ========== Paso 2: cliente y cobro ========== --}}
        <section id="paso2" class="paso-panel" hidden>
            <div class="cab2">
                <div><span class="paso-n">2</span> <b>Cobro</b></div>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="volver"><i class="bi bi-arrow-left"></i> Volver al pedido</button>
            </div>
            <div class="cuerpo2">
                <div class="resumen2" id="resumen"></div>

                <div class="form-label mt-2 mb-1">Cliente</div>
                <div class="cli-elegido" id="cliElegido"></div>
                <div class="cli-buscar mt-2">
                    <input class="form-control form-control-sm" id="cliBuscar" placeholder="Buscar registrado: nombre o teléfono" autocomplete="off" aria-label="Buscar cliente registrado">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="cliNuevoBtn" title="Registrar cliente nuevo"><i class="bi bi-person-plus"></i> Nuevo</button>
                </div>
                <div class="cli-res" id="cliRes" hidden></div>
                <div class="cli-nuevo" id="cliNuevo" hidden>
                    <input class="form-control form-control-sm" id="nuNombre" placeholder="Nombre" maxlength="100">
                    <input class="form-control form-control-sm" id="nuTel" placeholder="Teléfono (opcional)" maxlength="20" inputmode="tel">
                    <button type="button" class="btn btn-sm btn-primary" id="nuGuardar">Guardar</button>
                    <div class="small mt-1 w-100" id="nuMsg"></div>
                </div>
                <div id="refBox" class="mt-2">
                    <label class="form-label small mb-1" for="nombre_referencia">Nombre para llamar <span class="small-muted">(opcional, sin registrarlo)</span></label>
                    <input class="form-control form-control-sm" id="nombre_referencia" name="nombre_referencia" maxlength="60" placeholder="Ej.: Juan" value="{{ old('nombre_referencia') }}">
                </div>
                <input type="hidden" name="id_cliente" id="id_cliente" value="{{ old('id_cliente', $mostrador) }}">

                <div class="desc-linea mt-3"><label for="descuento">Descuento</label>
                    <input class="form-control form-control-sm text-end" type="number" min="0" max="100" step="1" name="descuento_pct" id="descuento" value="{{ old('descuento_pct', 0) }}"> %
                    <span class="ms-auto" id="descMonto">− Bs 0.00</span></div>
                <div class="total"><span>Total</span><span id="total">Bs 0.00</span></div>

                <div class="metodos mt-2">
                    <div><label class="form-label small mb-1" for="qr"><i class="bi bi-qr-code"></i> QR</label><input class="form-control" type="number" min="0" step="0.5" name="pagos[qr]" id="qr" value="{{ old('pagos.qr') }}" placeholder="0.00"></div>
                    <div><label class="form-label small mb-1" for="efectivo"><i class="bi bi-cash"></i> Efectivo recibido</label><input class="form-control" type="number" min="0" step="0.5" name="pagos[efectivo_recibido]" id="efectivo" value="{{ old('pagos.efectivo_recibido') }}" placeholder="0.00"></div>
                </div>
                <div class="billetes">
                    <button type="button" class="btn btn-sm btn-soft" data-b="exacto">Exacto</button>
                    @foreach ([20, 50, 100, 200] as $b)<button type="button" class="btn btn-sm btn-outline-secondary" data-b="{{ $b }}">Bs {{ $b }}</button>@endforeach
                </div>
            </div>
            <div class="pie2">
                <div id="estadoPago" class="cambio-box mt-0 mb-2" hidden></div>
                <div id="errQr" class="small mb-1" style="color:var(--negative-ink)" hidden>El QR no puede pasar del total: no da cambio.</div>
                <button class="btn btn-primary btn-lg w-100" id="btnRegistrar" {{ $caja ? '' : 'disabled' }}>Registrar pedido</button>
                <p class="small-muted mt-1 mb-0">Sin montos = queda con saldo y se cobra después.</p>
            </div>
        </section>
        <div id="ocultos"></div>
    </aside>
</form>
@endsection
@push('scripts')
<script>
(() => {
    const bs = n => 'Bs ' + (Math.round(n * 100) / 100).toFixed(2);
    const $ = s => document.querySelector(s);
    const esc = t => String(t).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const hayCaja = {{ $caja ? 'true' : 'false' }};
    const MOSTRADOR = {{ (int) $mostrador }};
    const clientes = @json($clientesJs);
    const botones = [...document.querySelectorAll('.tam3')];
    const info = {};
    botones.forEach(b => info[b.dataset.pizza + '-' + b.dataset.tam] = b.dataset);
    const carrito = new Map();
    let total = 0, ultimo = null;

    // ---------- paso 1: armar el pedido ----------
    const previo = @json(old('items', []));
    Object.entries(previo).forEach(([p, ts]) => Object.entries(ts).forEach(([t, q]) => { if (+q > 0 && info[p + '-' + t]) carrito.set(p + '-' + t, +q); }));

    function cambiar(clave, delta) {
        const max = parseInt(info[clave].max, 10);
        const q = Math.min(max, Math.max(0, (carrito.get(clave) || 0) + delta));
        q ? carrito.set(clave, q) : carrito.delete(clave);
        if (delta > 0) ultimo = clave;
        dibujar();
    }

    function dibujar() {
        let sub = 0, n = 0, html = '', ocultos = '', resumen = '';
        carrito.forEach((q, clave) => {
            const d = info[clave], linea = q * parseFloat(d.precio);
            sub += linea; n += q;
            html += `<div class="item2 ${clave === ultimo ? 'recien' : ''}" data-k="${clave}">
                <div class="q2">${q}×</div>
                <div class="nm"><b>${esc(d.nombre)}</b><span class="tz">${esc(d.tnombre)}</span><div class="pu">${bs(d.precio)} c/u</div></div>
                <div class="der"><b>${bs(linea)}</b><div class="ctrl">
                    <button type="button" data-k="${clave}" data-d="-1" aria-label="Quitar una">−</button>
                    <button type="button" data-k="${clave}" data-d="1" aria-label="Agregar una" ${q >= +d.max ? 'disabled' : ''}>+</button>
                    <button type="button" data-k="${clave}" data-d="-999" aria-label="Eliminar línea" class="del"><i class="bi bi-trash3"></i></button></div></div></div>`;
            resumen += `<div class="r"><span>${q}× ${esc(d.nombre)} <span class="small-muted">${esc(d.tnombre.toLowerCase())}</span></span><span>${bs(linea)}</span></div>`;
            const [p, t] = clave.split('-');
            ocultos += `<input type="hidden" name="items[${p}][${t}]" value="${q}">`;
        });
        $('#lineas').innerHTML = html || '<div class="vacio2"><i class="bi bi-hand-index"></i><p>Toca un tamaño en la tarjeta de la pizza para agregarla.</p></div>';
        $('#ocultos').innerHTML = ocultos;
        $('#cuenta').textContent = n === 1 ? '· 1 pizza' : '· ' + n + ' pizzas';
        $('#vaciar').hidden = n === 0;
        botones.forEach(b => {
            const q = carrito.get(b.dataset.pizza + '-' + b.dataset.tam) || 0, g = b.querySelector('.globo');
            b.classList.toggle('tiene', q > 0); g.hidden = q === 0; g.textContent = '×' + q;
            if (+b.dataset.max > 0) b.disabled = q >= +b.dataset.max;
        });
        $('#total1').textContent = bs(sub);
        $('#aCobro').disabled = n === 0;
        $('#resumen').innerHTML = `<div class="r tit"><span>${n} pizza(s)</span><span>${bs(sub)}</span></div>` + resumen;
        const pct = Math.min(100, Math.max(0, parseFloat($('#descuento').value) || 0));
        const desc = Math.round(sub * pct) / 100;
        total = Math.round((sub - desc) * 100) / 100;
        $('#descMonto').textContent = '− ' + bs(desc);
        $('#total').textContent = bs(total);
        cobro(n > 0);
        const nuevo = document.querySelector('.item2.recien');
        if (nuevo) { nuevo.scrollIntoView({ block: 'nearest' }); setTimeout(() => nuevo.classList.remove('recien'), 900); }
        ultimo = null;
        if (n === 0) paso(1);
    }

    function cobro(hayItems) {
        const qr = parseFloat($('#qr').value) || 0, ef = parseFloat($('#efectivo').value) || 0, box = $('#estadoPago');
        const excede = qr > total + 0.001;
        $('#errQr').hidden = !excede;
        $('#btnRegistrar').disabled = !hayCaja || !hayItems || excede;
        if (!hayItems) { box.hidden = true; return; }
        const resto = Math.max(0, total - qr), aplicado = Math.min(ef, resto), cambio = Math.max(0, ef - resto), saldo = Math.round((resto - aplicado) * 100) / 100;
        box.hidden = false;
        if (saldo > 0) { box.className = 'cambio-box debe'; box.innerHTML = `Queda saldo pendiente<div class="grande">${bs(saldo)}</div>`; }
        else {
            box.className = 'cambio-box pagado';
            const partes = [qr && 'QR ' + bs(qr), aplicado && 'efectivo ' + bs(aplicado)].filter(Boolean).join(' + ');
            box.innerHTML = `Pagado${partes ? ' (' + partes + ')' : ''}<div class="grande">Cambio ${bs(cambio)}</div>`;
        }
    }

    function paso(n) { $('#paso1').hidden = n !== 1; $('#paso2').hidden = n !== 2; if (n === 2) $('#qr').focus({ preventScroll: true }); }

    botones.forEach(b => b.addEventListener('click', () => cambiar(b.dataset.pizza + '-' + b.dataset.tam, 1)));
    $('#lineas').addEventListener('click', e => { const b = e.target.closest('button[data-k]'); if (b) cambiar(b.dataset.k, parseInt(b.dataset.d, 10)); });
    $('#vaciar').addEventListener('click', () => { if (confirm('¿Vaciar el pedido?')) { carrito.clear(); dibujar(); } });
    $('#aCobro').addEventListener('click', () => paso(2));
    $('#volver').addEventListener('click', () => paso(1));
    document.querySelectorAll('.cats button').forEach(b => b.addEventListener('click', () => {
        document.querySelectorAll('.cats button').forEach(x => x.classList.toggle('on', x === b));
        document.querySelectorAll('.pz2').forEach(c => c.hidden = b.dataset.cat !== '' && c.dataset.cat !== b.dataset.cat);
    }));
    document.querySelectorAll('[data-b]').forEach(b => b.addEventListener('click', () => {
        const qr = parseFloat($('#qr').value) || 0;
        $('#efectivo').value = b.dataset.b === 'exacto' ? Math.max(0, total - qr).toFixed(2) : b.dataset.b;
        dibujar();
    }));
    ['#descuento', '#qr', '#efectivo'].forEach(s => $(s).addEventListener('input', dibujar));

    // ---------- cliente: mostrador, buscar o registrar sin salir ----------
    function elegir(c) {
        $('#id_cliente').value = c ? c.id : MOSTRADOR;
        $('#cliElegido').innerHTML = c
            ? `<div><b>${esc(c.nombre)}</b>${c.telefono ? ' · ' + esc(c.telefono) : ''}<div class="small"><span class="pill pill-puntos"><i class="bi bi-star-fill"></i> ${c.puntos} puntos</span> <span class="small-muted">+1 al entregar este pedido</span></div></div>
               <button type="button" class="btn btn-sm btn-link p-0" id="cliQuitar">Quitar</button>`
            : `<div><b>Cliente mostrador</b><div class="small-muted">Sin registrar · no acumula puntos</div></div>`;
        $('#refBox').hidden = !!c;
        if (c) $('#nombre_referencia').value = '';
        $('#cliRes').hidden = true; $('#cliBuscar').value = '';
        document.getElementById('cliQuitar')?.addEventListener('click', () => elegir(null));
    }
    // busca sin importar tildes ni mayúsculas: «perez» encuentra a «Pérez»
    const norm = t => String(t).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    $('#cliBuscar').addEventListener('input', e => {
        const t = norm(e.target.value.trim()), dig = t.replace(/\D/g, '');
        const res = t.length < 2 ? [] : clientes.filter(c => norm(c.nombre).includes(t) || (dig && (c.telefono || '').replace(/\D/g, '').includes(dig))).slice(0, 6);
        $('#cliRes').hidden = t.length < 2;
        $('#cliRes').innerHTML = res.length ? res.map(c => `<button type="button" data-id="${c.id}">${esc(c.nombre)} <span class="small-muted">${esc(c.telefono || '')}</span> <span class="pill pill-puntos">${c.puntos} pts</span></button>`).join('')
            : '<div class="small-muted p-2">No está registrado. Usa «Nuevo» o déjalo como Cliente mostrador.</div>';
    });
    $('#cliRes').addEventListener('click', e => { const b = e.target.closest('button[data-id]'); if (b) elegir(clientes.find(c => c.id === +b.dataset.id)); });
    $('#cliNuevoBtn').addEventListener('click', () => { $('#cliNuevo').hidden = !$('#cliNuevo').hidden; $('#nuNombre').focus(); });
    $('#nuGuardar').addEventListener('click', async () => {
        const nombre = $('#nuNombre').value.trim(), telefono = $('#nuTel').value.trim(), msg = $('#nuMsg');
        if (!nombre) { msg.textContent = 'Escribe el nombre.'; return; }
        const btn = $('#nuGuardar'); if (btn.disabled) return; btn.disabled = true;
        try {
            const r = await fetch(@json(route('clientes.rapido')), { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ nombre, telefono }) });
            const c = await r.json();
            if (!r.ok) { msg.textContent = Object.values(c.errors || { e: [c.message] })[0][0]; return; }
            if (!clientes.some(x => x.id === c.id)) clientes.push(c);
            elegir(c); $('#cliNuevo').hidden = true; $('#nuNombre').value = $('#nuTel').value = ''; msg.textContent = '';
            if (c.existia) alert('Ese teléfono ya estaba registrado: se eligió a ' + c.nombre + '.');
        } catch (e) { msg.textContent = 'No se pudo guardar. Revisa la conexión.'; }
        finally { btn.disabled = false; }
    });

    // Enter NUNCA registra el pedido (solo el botón «Registrar pedido»):
    // en el buscador elige el primer resultado y en «Nuevo cliente» guarda al cliente.
    $('#formPedido').addEventListener('keydown', e => {
        if (e.key !== 'Enter' || e.target.tagName !== 'INPUT') return;
        e.preventDefault();
        if (e.target.id === 'cliBuscar') $('#cliRes button[data-id]')?.click();
        else if (e.target.id === 'nuNombre' || e.target.id === 'nuTel') $('#nuGuardar').click();
    });

    elegir(clientes.find(c => c.id === +$('#id_cliente').value) || null);
    dibujar();
    @if ($errors->any() && old('items')) paso(2); @endif
})();
</script>
@endpush
