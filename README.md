# Pizzería Ráfaga — Sistema de pedidos, cobro, caja e inventario

Proyecto final de **INF-422 Ingeniería de Software I** (UAGRM · Facultad Integral de Ichilo).
Caso de estudio ficticio de una pizzería de Yapacaní.

**Equipo:** Duran Pacheco Rider · Calizaya Eyzaguirre Melquisedec · Ramos Luis Alejo Fernando

## Qué hace
- Cuatro roles: Cliente (sin cuenta), Cajero, Cocina y Administrador.
- Pizzas en 3 tamaños (personal, mediana, familiar) con precio propio y foto.
- Pedidos con descuento, cobro mixto (QR + efectivo) y cambio automático.
- Inventario: cada pizza gasta 1 masa de su tamaño + su receta × factor (0.6 / 1 / 1.5);
  "alcanza para" por tamaño, aviso de stock bajo y «agotada hoy».
- Compras: el administrador registra cada compra (a un proveedor o en el mercado, con costo
  opcional); sube el stock y queda en el historial y en el gasto de Reportes.
- Caja: apertura con un monto, efectivo esperado y cierre con arqueo (faltante o sobrante).
- Tablero de cocina (nuevo → en el horno → listo) y entrega solo con el pedido pagado.
- Pedido web listo que nadie recoge: «No lo recogieron» (se anula sin devolver stock).
- Página pública: menú con fotos y **pedido en línea para recoger** (queda «por confirmar»
  hasta que el cajero lo acepta), seguimiento del pedido y aviso de abierto/cerrado.
- Resumen del día y reportes (ventas por hora y día, pizza más vendida, tamaños, mostrador/web,
  métodos de pago, mejores clientes, gasto en compras, cierres de caja).
- Uso seguro: no se registra dos veces lo mismo (doble clic o «atrás»), botones «Volver»,
  aviso antes de cerrar la caja con pendientes y páginas de error en español.
- Fuera de alcance: delivery, pago en línea, mermas, compras pagadas con dinero de la caja, canje de
  puntos, modificar un pedido ya registrado, bebidas, varias sucursales, facturación SIAT.

## Tecnologías
PHP 8.2 o superior · Laravel 11 · MySQL/MariaDB (XAMPP) · Blade + Bootstrap 5 (archivos locales, funciona sin internet) · PHPUnit 11.

## Arquitectura (MVC en capas)
Vistas Blade → Controladores (`app/Http/Controllers`) → Servicios (`app/Services`)
→ Repositorios con interfaz (`app/Repositories`) → Modelos Eloquent (`app/Models`) → MySQL.

## Instalar
Ver `INSTALACION.md`. Usuarios de prueba: `admin / admin123`, `cajero / cajero123`, `cocina / cocina123`.

## Pruebas
```
php vendor/bin/phpunit --testdox
```
