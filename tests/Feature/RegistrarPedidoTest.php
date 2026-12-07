<?php

namespace Tests\Feature;

use App\Models\Caja;
use App\Models\Empleado;
use App\Models\Ingrediente;
use App\Models\Pedido;
use App\Models\Pizza;
use App\Models\Tamano;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pruebas de integración: ruta → controlador → servicios → repositorios → base de datos. */
class RegistrarPedidoTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;   // usa DatabaseSeeder (datos de ejemplo)

    private function cajero(): Empleado
    {
        return Empleado::where('usuario', 'cajero')->first();
    }

    private function tam(string $nombre): int
    {
        return Tamano::where('nombre', $nombre)->value('id_tamano');
    }

    private function stock(string $nombre): float
    {
        return (float) Ingrediente::where('nombre', $nombre)->value('stock');
    }

    public function test_registrar_pedido_descuenta_stock_y_registra_el_pago(): void
    {
        $hawaiana = Pizza::where('nombre', 'Hawaiana')->first();
        $pinaAntes = $this->stock('Piña');

        $r = $this->actingAs($this->cajero())->post('/pedidos', [
            'id_cliente' => 1, 'items' => [$hawaiana->id_pizza => [$this->tam('Mediana') => 2]],
            'pagos' => ['qr' => 10, 'efectivo_recibido' => 20],
        ]);

        $pedido = Pedido::latest('id_pedido')->first();
        $r->assertRedirect(route('pedidos.nota', $pedido));
        $this->assertSame('23.00', $pedido->total);                       // 2 × 11.50
        $this->assertEqualsWithDelta($pinaAntes - 0.30, $this->stock('Piña'), 0.0001);   // 2 × 0.150
        $this->assertSame(0.0, $pedido->load('pagos')->saldo());
        $this->assertSame(7.0, $pedido->pagos->firstWhere('metodo_pago', 'efectivo')->cambio());   // recibió 20 por 13
        $r->assertSessionHas('ok', fn ($m) => str_contains($m, 'cambio: Bs 7.00'));
    }

    public function test_stock_insuficiente_no_guarda_nada(): void
    {
        $hawaiana = Pizza::where('nombre', 'Hawaiana')->first();   // la piña alcanza para 4 medianas
        $pedidosAntes = Pedido::count();
        $pinaAntes = $this->stock('Piña');

        $r = $this->actingAs($this->cajero())->from('/pedidos/nuevo')
            ->post('/pedidos', ['id_cliente' => 1, 'items' => [$hawaiana->id_pizza => [$this->tam('Mediana') => 5]]]);

        $r->assertRedirect('/pedidos/nuevo')->assertSessionHasErrors('negocio');
        $this->assertSame($pedidosAntes, Pedido::count());
        $this->assertSame($pinaAntes, $this->stock('Piña'));
    }

    public function test_sin_caja_abierta_no_se_puede_vender(): void
    {
        Caja::whereNull('fecha_cierre')->update(['fecha_cierre' => now(), 'monto_esperado' => 0, 'monto_contado' => 0]);

        $this->actingAs($this->cajero())->from('/pedidos/nuevo')
            ->post('/pedidos', ['id_cliente' => 1, 'items' => [1 => [$this->tam('Mediana') => 1]]])
            ->assertSessionHasErrors(['negocio' => 'No tienes una caja abierta. Abre la caja antes de vender o cobrar.']);
    }

    public function test_anular_repone_stock_y_devuelve_el_dinero(): void
    {
        $this->actingAs($this->cajero())->post('/pedidos', ['id_cliente' => 1, 'items' => [1 => [$this->tam('Mediana') => 2]], 'pagos' => ['efectivo_recibido' => 17]]);
        $pedido = Pedido::latest('id_pedido')->first();
        $mozzarella = $this->stock('Mozzarella');

        $this->actingAs($this->cajero())->post("/pedidos/{$pedido->id_pedido}/anular", ['motivo' => 'Se equivocó de pizza']);

        $this->assertSame('anulado', $pedido->fresh()->estado);
        $this->assertEqualsWithDelta($mozzarella + 0.4, $this->stock('Mozzarella'), 0.0001);
        $this->assertSame(0.0, (float) $pedido->pagos()->sum('monto'));   // pago + devolución = 0
    }

    public function test_cocina_no_puede_entrar_a_caja_ni_a_reportes(): void
    {
        $cocina = Empleado::where('usuario', 'cocina')->first();
        $this->actingAs($cocina)->get('/caja')->assertForbidden();
        $this->actingAs($cocina)->get('/reportes')->assertForbidden();
        $this->actingAs($cocina)->get('/cocina')->assertOk();
    }

    public function test_no_se_entrega_un_pedido_con_saldo(): void
    {
        $pedido = Pedido::where('estado', 'nuevo')->first();   // del seeder: pagará después
        $pedido->update(['estado' => 'listo']);

        $this->actingAs($this->cajero())->from('/pedidos')->post("/pedidos/{$pedido->id_pedido}/entregar")
            ->assertSessionHasErrors('negocio');
        $this->assertSame('listo', $pedido->fresh()->estado);
    }
}
