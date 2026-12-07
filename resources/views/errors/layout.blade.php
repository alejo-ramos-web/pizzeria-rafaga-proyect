{{-- Páginas de error propias: no consultan la base de datos (funcionan aunque MySQL esté apagado) --}}
<!doctype html>
<html lang="es">
<head>
    @include('partials.head')
    <title>@yield('titulo') · Pizzería Ráfaga</title>
</head>
<body>
<div class="d-flex align-items-center justify-content-center px-3" style="min-height:100vh">
    <div class="panel text-center aparece" style="max-width:460px">
        @include('partials.logo', ['logoTam' => 44])
        <div class="error-codigo mt-3">@yield('codigo')</div>
        <h1 class="mt-1">@yield('titulo')</h1>
        <p class="muted mt-2">@yield('mensaje')</p>
        <div class="d-flex gap-2 justify-content-center flex-wrap mt-3">
            <a class="btn btn-outline-secondary" href="javascript:history.back()"><i class="bi bi-arrow-left"></i> Volver</a>
            <a class="btn btn-primary" href="{{ url('/inicio') }}">Ir al inicio</a>
        </div>
    </div>
</div>
</body>
</html>
