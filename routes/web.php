<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CajaController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\CocinaController;
use App\Http\Controllers\CompraController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DisponibilidadController;
use App\Http\Controllers\EmpleadoController;
use App\Http\Controllers\IngredienteController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\PedidoController;
use App\Http\Controllers\PedidoWebController;
use App\Http\Controllers\PizzaController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\ReporteController;
use Illuminate\Support\Facades\Route;

// ---------- Público (Cliente, sin iniciar sesión) ----------
Route::get('/', [MenuController::class, 'index'])->name('menu');
Route::post('/pedir', [MenuController::class, 'pedir'])->middleware(['throttle:10,1', 'una.vez'])->name('pedir');
Route::get('/seguimiento/{pedido}', [MenuController::class, 'seguimiento'])->middleware('signed')->name('seguimiento');
Route::post('/consultar', [MenuController::class, 'consultar'])->name('consulta');
Route::get('/consultar', fn () => redirect()->route('menu'));   // por si alguien recarga o guarda la dirección

// ---------- Autenticación ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.entrar');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/inicio', [AuthController::class, 'inicio'])->name('inicio');

    // ---------- Cajero y Administrador ----------
    Route::middleware('rol:cajero,admin')->group(function () {
        Route::get('/caja', [CajaController::class, 'show'])->name('caja.show');
        Route::post('/caja/abrir', [CajaController::class, 'abrir'])->name('caja.abrir');
        Route::post('/caja/cerrar', [CajaController::class, 'cerrar'])->name('caja.cerrar');

        Route::get('/pedidos/web/contador', [PedidoWebController::class, 'contador'])->name('web.contador');
        Route::post('/pedidos/{pedido}/confirmar', [PedidoWebController::class, 'confirmar'])->name('web.confirmar');
        Route::post('/pedidos/{pedido}/no-recogido', [PedidoWebController::class, 'noRecogido'])->name('web.no-recogido');
        Route::post('/menu-del-dia/{pizza}/agotada', [DisponibilidadController::class, 'alternar'])->name('pizzas.agotada');

        Route::get('/pedidos', [PedidoController::class, 'index'])->name('pedidos.index');
        Route::get('/pedidos/nuevo', [PedidoController::class, 'create'])->name('pedidos.create');
        Route::post('/pedidos', [PedidoController::class, 'store'])->middleware('una.vez')->name('pedidos.store');
        Route::get('/pedidos/{pedido}', [PedidoController::class, 'nota'])->name('pedidos.nota');
        Route::post('/pedidos/{pedido}/anular', [PedidoController::class, 'anular'])->name('pedidos.anular');
        Route::post('/pedidos/{pedido}/entregar', [PedidoController::class, 'entregar'])->name('pedidos.entregar');
        Route::get('/pedidos/{pedido}/cobrar', [PagoController::class, 'create'])->name('pagos.create');
        Route::post('/pedidos/{pedido}/cobrar', [PagoController::class, 'store'])->middleware('una.vez')->name('pagos.store');

        Route::post('/clientes/rapido', [ClienteController::class, 'rapido'])->name('clientes.rapido');
        Route::resource('clientes', ClienteController::class)->except('show')->parameters(['clientes' => 'cliente']);
    });

    // ---------- Cocina y Administrador ----------
    Route::middleware('rol:cocina,admin')->group(function () {
        Route::get('/cocina', [CocinaController::class, 'index'])->name('cocina.index');
        Route::post('/cocina/{pedido}/avanzar', [CocinaController::class, 'avanzar'])->name('cocina.avanzar');
    });

    // ---------- Solo Administrador ----------
    Route::middleware('rol:admin')->group(function () {
        Route::get('/resumen', [DashboardController::class, 'index'])->name('dashboard');
        Route::resource('pizzas', PizzaController::class)->except('show');
        Route::get('/compras', [CompraController::class, 'index'])->name('compras.index');
        Route::get('/ingredientes/{ingrediente}/comprar', [CompraController::class, 'create'])->name('compras.create');
        Route::post('/ingredientes/{ingrediente}/comprar', [CompraController::class, 'store'])->middleware('una.vez')->name('compras.store');
        Route::resource('ingredientes', IngredienteController::class)->except('show')->parameters(['ingredientes' => 'ingrediente']);
        Route::resource('proveedores', ProveedorController::class)->except('show')->parameters(['proveedores' => 'proveedor']);
        Route::resource('empleados', EmpleadoController::class)->except('show')->parameters(['empleados' => 'empleado']);
        Route::get('/reportes', [ReporteController::class, 'index'])->name('reportes.index');
    });
});
