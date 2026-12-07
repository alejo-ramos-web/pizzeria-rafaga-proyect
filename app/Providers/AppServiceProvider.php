<?php

namespace App\Providers;

use App\Repositories\Contracts\CajaRepositoryInterface;
use App\Repositories\Contracts\IngredienteRepositoryInterface;
use App\Repositories\Contracts\PagoRepositoryInterface;
use App\Repositories\Contracts\PedidoRepositoryInterface;
use App\Repositories\Eloquent\EloquentCajaRepository;
use App\Repositories\Eloquent\EloquentIngredienteRepository;
use App\Repositories\Eloquent\EloquentPagoRepository;
use App\Repositories\Eloquent\EloquentPedidoRepository;
use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use App\Models\Pedido;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /** Inversión de dependencias: cada interfaz se resuelve con su implementación Eloquent. */
    public array $bindings = [
        PedidoRepositoryInterface::class => EloquentPedidoRepository::class,
        IngredienteRepositoryInterface::class => EloquentIngredienteRepository::class,
        PagoRepositoryInterface::class => EloquentPagoRepository::class,
        CajaRepositoryInterface::class => EloquentCajaRepository::class,
    ];

    public function register(): void
    {
    }

    public function boot(): void
    {
        Carbon::setLocale('es');
        Paginator::useBootstrapFive();
        // @bs($monto)  ->  Bs 1,234.50
        Blade::directive('bs', fn ($e) => "<?php echo 'Bs '.number_format((float)($e), 2, '.', ','); ?>");
        // @num($cantidad)  ->  24.4 (sin ceros de más)
        // aviso de pedidos web por confirmar en el menú lateral (cajero y administrador)
        View::composer('layouts.app', function ($view) {
            $u = auth()->user();
            $view->with('webPendientes', $u && in_array($u->rol, ['admin', 'cajero'], true)
                ? Pedido::where('estado', 'por_confirmar')->count() : 0);
        });
        // @unico → código de un solo uso para formularios que registran algo (ver UnaSolaVez)
        Blade::directive('unico', fn () => '<input type="hidden" name="_unico" value="<?php echo \\Illuminate\\Support\\Str::uuid(); ?>">');
        Blade::directive('num', fn ($e) => "<?php echo rtrim(rtrim(number_format((float)($e), 3, '.', ','), '0'), '.'); ?>");
    }
}
