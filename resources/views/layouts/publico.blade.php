<!doctype html>
<html lang="es">
<head>
    @include('partials.head')
    <title>@yield('titulo', 'Menú') · Pizzería Ráfaga</title>
    @stack('head')
</head>
<body class="pub">
<header class="pub-top">
    <div class="inner">
        <a href="{{ route('menu') }}" class="d-flex align-items-center gap-2 text-decoration-none" style="color:var(--text)">@include('partials.logo', ['logoTam' => 28])<b style="font-size:18px;white-space:nowrap">Pizzería Ráfaga</b></a>
        <div class="d-flex align-items-center gap-2">
            @yield('estado-top')
            <a href="{{ route('login') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-person"></i><span class="d-none d-sm-inline"> Personal</span></a>
        </div>
    </div>
</header>
<main class="pub-main">
    @include('partials.mensajes')
    @yield('contenido')
</main>
<footer class="pub-pie">
    <div class="inner">
        <div><b>Pizzería Ráfaga</b> · {{ config('rafaga.direccion') }} · <i class="bi bi-telephone"></i> {{ config('rafaga.telefono') }}</div>
        <div>{{ config('rafaga.horario') }}</div>
    </div>
</footer>
<script src="{{ asset('js/formularios.js') }}"></script>
@stack('scripts')
</body>
</html>
