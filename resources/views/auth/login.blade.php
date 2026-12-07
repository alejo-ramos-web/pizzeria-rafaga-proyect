<!doctype html>
<html lang="es">
<head>
    @include('partials.head')
    <title>Iniciar sesión · Pizzería Ráfaga</title>
</head>
<body>
<div class="login-wrap">
    <section class="login-art">
        <div class="d-flex align-items-center gap-2">@include('partials.logo', ['logoTam' => 34, 'logoColor' => '#ffffff', 'logoFondo' => '#b5372a'])<b style="font-size:20px">Pizzería Ráfaga</b></div>
        <div>
            <h1>Del horno a la caja,<br>sin perder una pizza.</h1>
            <p class="mt-3">Pedidos, cobro mixto, caja e inventario por receta. Yapacaní.</p>
        </div>
        <p class="small mb-0" style="color:#f6c9c1">{{ config('rafaga.direccion') }} · {{ config('rafaga.telefono') }}</p>
    </section>
    <section class="login-form">
        <form method="POST" action="{{ route('login.entrar') }}" class="aparece">
            @csrf
            <h2 style="font-size:24px;font-weight:700">Iniciar sesión</h2>
            <p class="muted mb-4">Ingresa con tu usuario de empleado.</p>
            @include('partials.mensajes')
            <div class="mb-3">
                <label class="form-label" for="usuario">Usuario</label>
                <input class="form-control form-control-lg" id="usuario" name="usuario" value="{{ old('usuario') }}" autocomplete="username" autofocus required>
            </div>
            <div class="mb-4">
                <label class="form-label" for="password">Contraseña</label>
                <input class="form-control form-control-lg" id="password" type="password" name="password" autocomplete="current-password" required>
            </div>
            <button class="btn btn-primary btn-lg w-100">Entrar</button>
            <a href="{{ route('menu') }}" class="d-block text-center mt-3">Ver el menú y consultar un pedido</a>
        </form>
    </section>
</div>
</body>
</html>
