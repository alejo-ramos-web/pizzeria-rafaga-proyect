<?php

namespace App\Services;

use App\Models\Caja;
use App\Models\Cliente;
use App\Models\DetallePedido;
use App\Models\Ingrediente;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\Pizza;
use App\Models\Reposicion;
use App\Models\Tamano;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/** Consultas para el resumen del día y los reportes (excluye pedidos anulados). */
class ReporteService
{
    public function __construct(private StockService $stock)
    {
    }

    private function validos(CarbonInterface $desde, CarbonInterface $hasta)
    {
        return Pedido::whereNotIn('estado', ['anulado', 'por_confirmar'])->whereBetween('fecha', [$desde->copy()->startOfDay(), $hasta->copy()->endOfDay()]);
    }

    public function ventas(CarbonInterface $desde, CarbonInterface $hasta): array
    {
        $q = $this->validos($desde, $hasta);
        $total = round((float) (clone $q)->sum('total'), 2);
        $cantidad = (clone $q)->count();
        return ['total' => $total, 'pedidos' => $cantidad, 'ticket' => $cantidad ? round($total / $cantidad, 2) : 0.0];
    }

    /** [fecha Y-m-d => total] con todos los días del rango (los días sin ventas en 0). */
    public function ventasPorDia(CarbonInterface $desde, CarbonInterface $hasta): array
    {
        $dias = [];
        for ($d = $desde->copy()->startOfDay(); $d <= $hasta; $d->addDay()) {
            $dias[$d->format('Y-m-d')] = 0.0;
        }
        foreach ($this->validos($desde, $hasta)->get(['fecha', 'total']) as $p) {
            $k = $p->fecha->format('Y-m-d');
            if (isset($dias[$k])) {
                $dias[$k] = round($dias[$k] + (float) $p->total, 2);
            }
        }
        return $dias;
    }

    /** [hora => total] del día, con todas las horas de atención (las horas sin ventas en 0). */
    public function ventasPorHora(CarbonInterface $dia, int $desde = 11, int $hasta = 23): array
    {
        $filas = $this->validos($dia, $dia)->get(['fecha', 'total']);
        foreach ($filas as $p) {   // si hubo ventas fuera del horario, también se muestran
            $desde = min($desde, (int) $p->fecha->format('G'));
            $hasta = max($hasta, (int) $p->fecha->format('G'));
        }
        $horas = array_fill_keys(range($desde, $hasta), 0.0);
        foreach ($filas as $p) {
            $h = (int) $p->fecha->format('G');
            $horas[$h] = round($horas[$h] + (float) $p->total, 2);
        }
        return $horas;
    }

    /** Ranking de pizzas por unidades, con el detalle por tamaño. */
    public function masVendidas(CarbonInterface $desde, CarbonInterface $hasta, int $limite = 10): Collection
    {
        $ids = $this->validos($desde, $hasta)->pluck('id_pedido');
        $tamanos = Tamano::pluck('nombre', 'id_tamano');
        return DetallePedido::whereIn('id_pedido', $ids)
            ->selectRaw('id_pizza, id_tamano, SUM(cantidad) as unidades, SUM(subtotal) as importe')
            ->groupBy('id_pizza', 'id_tamano')->get()
            ->groupBy('id_pizza')
            ->map(fn ($filas, $idPizza) => [
                'pizza' => Pizza::find($idPizza)?->nombre ?? '—',
                'unidades' => (int) $filas->sum('unidades'),
                'importe' => round((float) $filas->sum('importe'), 2),
                'porTamano' => $filas->sortBy('id_tamano')->mapWithKeys(fn ($f) => [$tamanos[$f->id_tamano] => (int) $f->unidades])->all(),
            ])
            ->sortByDesc('unidades')->take($limite)->values();
    }

    /**
     * Los clientes REGISTRADOS que más consumen en el periodo (sin «Cliente mostrador»).
     * Visitas = pedidos entregados = puntos ganados en el periodo.
     */
    public function mejoresClientes(CarbonInterface $desde, CarbonInterface $hasta, int $limite = 3): Collection
    {
        return Pedido::with('cliente')->where('estado', 'entregado')
            ->whereBetween('fecha', [$desde->copy()->startOfDay(), $hasta->copy()->endOfDay()])
            ->whereHas('cliente', fn ($c) => $c->where('nombre', '!=', Cliente::MOSTRADOR))
            ->selectRaw('id_cliente, COUNT(*) as visitas, SUM(total) as consumo')
            ->groupBy('id_cliente')->orderByDesc('consumo')->limit($limite)->get()
            ->map(fn ($f) => ['cliente' => Cliente::conPuntos()->find($f->id_cliente), 'visitas' => (int) $f->visitas,
                'consumo' => round((float) $f->consumo, 2)]);
    }

    /** La pizza más vendida en el periodo (null si no hubo ventas). */
    public function masVendida(CarbonInterface $desde, CarbonInterface $hasta): ?array
    {
        return $this->masVendidas($desde, $hasta, 1)->first();
    }

    /** [nombre del tamaño => unidades vendidas] */
    public function porTamano(CarbonInterface $desde, CarbonInterface $hasta): array
    {
        $ids = $this->validos($desde, $hasta)->pluck('id_pedido');
        $res = Tamano::orderBy('factor')->pluck('nombre', 'id_tamano')->mapWithKeys(fn ($n) => [$n => 0])->all();
        $filas = DetallePedido::whereIn('id_pedido', $ids)->selectRaw('id_tamano, SUM(cantidad) as u')->groupBy('id_tamano')->get();
        $nombres = Tamano::pluck('nombre', 'id_tamano');
        foreach ($filas as $f) {
            $res[$nombres[$f->id_tamano]] = (int) $f->u;
        }
        return $res;
    }

    /** [origen => cantidad de pedidos] para ver cuánto se vende por la página. */
    public function porOrigen(CarbonInterface $desde, CarbonInterface $hasta): array
    {
        $res = ['mostrador' => 0, 'web' => 0];
        foreach ($this->validos($desde, $hasta)->where('estado', '!=', 'por_confirmar')->selectRaw('origen, COUNT(*) n')->groupBy('origen')->get() as $f) {
            $res[$f->origen] = (int) $f->n;
        }
        return $res;
    }

    public function porMetodo(CarbonInterface $desde, CarbonInterface $hasta): array
    {
        $tot = array_fill_keys(array_keys(Pago::METODOS), 0.0);
        $filas = Pago::whereBetween('fecha_pago', [$desde->copy()->startOfDay(), $hasta->copy()->endOfDay()])
            ->selectRaw('metodo_pago, SUM(monto) as total')->groupBy('metodo_pago')->get();
        foreach ($filas as $f) {
            $tot[$f->metodo_pago] = round((float) $f->total, 2);
        }
        return $tot;
    }

    public function cierres(CarbonInterface $desde, CarbonInterface $hasta): Collection
    {
        return Caja::with('empleado')->whereBetween('fecha_apertura', [$desde->copy()->startOfDay(), $hasta->copy()->endOfDay()])
            ->orderByDesc('fecha_apertura')->get();
    }

    public function stockBajo(): Collection
    {
        return Ingrediente::with('proveedor')->whereColumn('stock', '<=', 'stock_minimo')->orderBy('nombre')->get();
    }

    /** "Alcanza para": cuántas pizzas de cada tamaño salen con el stock actual (las más escasas primero). */
    public function alcanzaPara(): Collection
    {
        return Pizza::with('ingredientes', 'tamanos.masa')->where('activa', true)->orderBy('nombre')->get()
            ->map(fn ($p) => ['pizza' => $p, 'tamanos' => $this->stock->disponibilidad($p)])
            ->map(fn ($x) => $x + ['minimo' => collect($x['tamanos'])->min('alcanza') ?? 0])
            ->sortBy('minimo')->values();
    }

    /** Gasto en compras del periodo: total, cantidad y por dónde se compró. */
    public function compras(CarbonInterface $desde, CarbonInterface $hasta): array
    {
        $compras = Reposicion::with('proveedor')->whereBetween('fecha', [$desde->copy()->startOfDay(), $hasta->copy()->endOfDay()])->get();
        $porLugar = $compras->groupBy(fn ($c) => $c->dondeTexto())
            ->map(fn ($g, $lugar) => ['lugar' => $lugar, 'compras' => $g->count(), 'gasto' => round((float) $g->sum('costo'), 2)])
            ->sortByDesc('gasto')->values();
        return ['total' => round((float) $compras->sum('costo'), 2), 'cantidad' => $compras->count(), 'porLugar' => $porLugar];
    }

    public function porCobrar(): array
    {
        $pendientes = Pedido::with('pagos')->whereNotIn('estado', ['anulado', 'por_confirmar'])->get()->filter(fn ($p) => $p->saldo() > 0);
        return ['total' => round($pendientes->sum(fn ($p) => $p->saldo()), 2), 'pedidos' => $pendientes->count()];
    }
}
