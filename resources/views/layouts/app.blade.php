@php
    $u = auth()->user();
    $nav = [];
    if ($u->rol === 'admin') { $nav[] = [null, [['dashboard', 'bi-grid-1x2', 'Resumen', 'dashboard']]]; }
    if (in_array($u->rol, ['admin', 'cajero'])) {
        $nav[] = ['Ventas', [
            ['pedidos.create', 'bi-plus-circle', 'Nuevo pedido', 'pedidos.create'],
            ['pedidos.index', 'bi-receipt', 'Pedidos', 'pedidos.index|pedidos.nota|pagos.*|web.*'],
            ['caja.show', 'bi-cash-coin', 'Caja', 'caja.*'],
            ['clientes.index', 'bi-people', 'Clientes', 'clientes.*'],
        ]];
    }
    if (in_array($u->rol, ['admin', 'cocina'])) {
        $nav[] = [$u->rol === 'admin' ? 'Cocina' : null, [['cocina.index', 'bi-fire', 'Tablero de cocina', 'cocina.*']]];
    }
    if ($u->rol === 'admin') {
        $nav[] = ['Catálogo', [
            ['pizzas.index', 'bi-pie-chart', 'Menú y recetas', 'pizzas.*'],
            ['ingredientes.index', 'bi-basket', 'Ingredientes', 'ingredientes.*'],
            ['compras.index', 'bi-bag-check', 'Compras', 'compras.*'],
            ['proveedores.index', 'bi-truck', 'Proveedores', 'proveedores.*'],
        ]];
        $nav[] = ['Administración', [
            ['empleados.index', 'bi-person-badge', 'Empleados', 'empleados.*'],
            ['reportes.index', 'bi-bar-chart', 'Reportes', 'reportes.*'],
        ]];
    }
    $iniciales = collect(explode(' ', $u->nombre))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('');
@endphp
<!doctype html>
<html lang="es">
<head>
    @include('partials.head')
    <title>@yield('titulo', 'Inicio') · Pizzería Ráfaga</title>
    @stack('head')
</head>
<body @yield("body-attr")>
<header class="app-top">
    <button class="btn-menu" type="button" aria-label="Abrir menú" aria-controls="menuLateral" aria-expanded="false" id="btnMenu"><i class="bi bi-list"></i></button>
    <a class="app-brand" href="{{ route('inicio') }}">@include('partials.logo') Ráfaga</a>
    <div class="top-mid">@yield('subtitulo-top', now()->translatedFormat('l j \d\e F'))</div>
    <div class="app-user">
        <span class="avatar">{{ mb_strtoupper($iniciales) }}</span>
        <span class="lh-sm">{{ $u->nombre }}<br><span class="small-muted">{{ \App\Models\Empleado::ROLES[$u->rol] }}</span></span>
        <form method="POST" action="{{ route('logout') }}" class="ms-2">@csrf
            <button class="btn btn-sm btn-outline-secondary" title="Cerrar sesión"><i class="bi bi-box-arrow-right"></i><span class="visually-hidden">Cerrar sesión</span></button>
        </form>
    </div>
</header>
<div class="app-body">
    <nav class="app-side" aria-label="Menú principal" id="menuLateral">
        @foreach ($nav as [$grupo, $items])
            @if ($grupo)<div class="grupo">{{ $grupo }}</div>@endif
            @foreach ($items as [$ruta, $icono, $texto, $patron])
                <a href="{{ route($ruta) }}" class="{{ request()->routeIs(...explode('|', $patron)) ? 'activo' : '' }}"><i class="bi {{ $icono }}"></i>{{ $texto }}
                    @if ($ruta === 'pedidos.index')<span class="aviso-web" id="avisoWeb" @if (! $webPendientes) hidden @endif>{{ $webPendientes }}</span>@endif
                </a>
            @endforeach
        @endforeach
    </nav>
    <div class="side-fondo" id="fondoMenu" hidden></div>
    <main class="app-main">
        @include('partials.mensajes')
        @yield('contenido')
    </main>
</div>
<div class="toast-web" id="toastWeb" role="status" aria-live="polite" hidden><i class="bi bi-globe2"></i> <span></span> <a href="{{ route('pedidos.index') }}">Ver</a></div>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/formularios.js') }}"></script>
<script>
(() => {
    // menú lateral en celular
    const btn = document.getElementById('btnMenu'), side = document.getElementById('menuLateral'), fondo = document.getElementById('fondoMenu');
    const abrir = on => { document.body.classList.toggle('menu-abierto', on); fondo.hidden = !on; btn.setAttribute('aria-expanded', on); };
    btn.addEventListener('click', () => abrir(!document.body.classList.contains('menu-abierto')));
    fondo.addEventListener('click', () => abrir(false));

    // aviso de pedidos web nuevos (cada 20 s)
    const aviso = document.getElementById('avisoWeb');
    if (!aviso) return;
    let antes = parseInt(aviso.textContent, 10) || 0;
    setInterval(async () => {
        try {
            const r = await fetch(@json(route('web.contador')), { headers: { 'Accept': 'application/json' } });
            const n = (await r.json()).pendientes;
            aviso.textContent = n; aviso.hidden = n === 0;
            if (n !== antes && document.body.dataset.recargaWeb && !document.querySelector('.modal.show, :focus-within > form select:focus')) { location.reload(); return; }
            if (n > antes) {
                const t = document.getElementById('toastWeb');
                t.querySelector('span').textContent = n === 1 ? 'Llegó un pedido web por confirmar.' : `Hay ${n} pedidos web por confirmar.`;
                t.hidden = false; setTimeout(() => t.hidden = true, 8000);
            }
            antes = n;
        } catch (e) { /* sin conexión: se intenta de nuevo */ }
    }, 20000);
})();
</script>
@stack('scripts')
</body>
</html>
