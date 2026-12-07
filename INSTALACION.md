# Instalación en Windows con XAMPP

## Requisitos
- **XAMPP con PHP 8.2 o superior** (por ejemplo XAMPP 8.2.12). Comprueba en una terminal: `php -v`.
  Si `php` no se reconoce, usa `C:\xampp\php\php.exe` en lugar de `php`.
- Git (para el repositorio) y VS Code.
- **No hace falta Composer ni Node:** la carpeta `vendor/` ya viene incluida en el zip.

## Pasos
1. Copia la carpeta `rafaga` dentro de `C:\xampp\htdocs\` → queda `C:\xampp\htdocs\rafaga`.
2. Abre el panel de XAMPP y enciende **Apache** y **MySQL**.
3. Entra a http://localhost/phpmyadmin y crea la base de datos **`bd_pizzeria`**
   (cotejamiento `utf8mb4_unicode_ci`).
4. Abre una terminal en `C:\xampp\htdocs\rafaga` y ejecuta:
   ```
   php artisan migrate:fresh --seed
   ```
   Crea las 14 tablas y carga los datos de ejemplo (incluye el pedido #1 del diagrama de objetos).
5. Abre http://localhost/rafaga/public

> El archivo `.env` ya viene configurado para XAMPP (usuario `root` sin contraseña).
> Si lo borras: copia `.env.example` como `.env` y ejecuta `php artisan key:generate`.

### Alternativa sin Apache
```
php artisan serve
```
y abre http://127.0.0.1:8000

### Abrir desde la tablet o el celular (red local)
1. Averigua la IP de la PC servidor: `ipconfig` → "Dirección IPv4" (por ejemplo 192.168.1.20).
2. Desde el otro equipo, en la misma Wi-Fi: `http://192.168.1.20/rafaga/public`
3. Si no abre, permite Apache en el Firewall de Windows.

## Usuarios
| Rol | Usuario | Contraseña | Entra a |
|---|---|---|---|
| Administrador | `admin` | `admin123` | Resumen del día |
| Cajero | `cajero` | `cajero123` | Nuevo pedido (ya tiene una caja abierta) |
| Cocina | `cocina` | `cocina123` | Tablero de cocina |

El menú público y la consulta de pedidos están en la página principal (sin iniciar sesión).
Para probar la consulta: pedido **1**, teléfono **555-1234**.
Para probar el pedido en línea: en la página principal elige pizzas, pon nombre y teléfono y envía;
luego entra como `cajero` → **Pedidos** (cuadro «Web») y confírmalo. La página solo recibe pedidos mientras
haya una caja abierta (si todas están cerradas, muestra «Cerrado»).

Horario, dirección y teléfono de la página se cambian en `config/rafaga.php`.
Las fotos de las pizzas están en `public/img/pizzas` (el administrador puede subir otras).

## El día de la defensa
Ejecuta `php artisan migrate:fresh --seed` esa mañana: los datos de ejemplo se crean con fechas
relativas a "hoy" (caja abierta, un pedido en el horno, uno sin pagar, un pedido web listo para
recoger, uno por confirmar, historial de ventas y de compras).

## Pruebas automatizadas
```
php vendor/bin/phpunit --testdox
```
Usan una base SQLite en memoria (no tocan `bd_pizzeria`). Deben salir 54 pruebas en verde.
Si dice que falta el driver SQLite: en `C:\xampp\php\php.ini` quita el `;` de
`extension=pdo_sqlite` y `extension=sqlite3`.

## Problemas comunes
| Síntoma | Solución |
|---|---|
| `could not find driver` | En `php.ini` activa `extension=pdo_mysql`. |
| `Access denied for user 'root'` | Revisa `DB_USERNAME` y `DB_PASSWORD` en `.env`. |
| `Unknown database 'bd_pizzeria'` | Crea la base en phpMyAdmin (paso 3). |
| Página en blanco o «Ocurrió un problema» | Mira `storage/logs/laravel.log`. Ejecuta `php artisan optimize:clear`. |
| Quiero ver el detalle técnico del error | En `.env` cambia `APP_DEBUG=false` a `APP_DEBUG=true` (solo mientras pruebas; para la defensa déjalo en `false`). |
| «La página estuvo abierta mucho tiempo…» | La sesión se renovó (dura 12 horas): vuelve a pulsar el botón. |
| Se ve sin estilos | Entra por `.../rafaga/public` (no por `.../rafaga`). |
| Requiere PHP 8.2 | Tu XAMPP es antiguo: instala XAMPP 8.2 o superior. |
| `Call to undefined function mb_...` | En `php.ini` activa `extension=mbstring`. |

## Actualizar desde una versión anterior (si ya la tenías instalada)
Las versiones nuevas cambian la base de datos y renombran migraciones, así que **no copies
encima**: reemplaza la carpeta completa.
1. Detén Apache en XAMPP.
2. Cambia el nombre de `C:\xampp\htdocs\rafaga` a `C:\rafaga_viejo` (respaldo fuera de htdocs).
3. Extrae el zip nuevo en `C:\` y mueve la carpeta `rafaga` a `C:\xampp\htdocs\`.
4. Enciende Apache y, en `C:\xampp\htdocs\rafaga`, ejecuta `php artisan migrate:fresh --seed`.
