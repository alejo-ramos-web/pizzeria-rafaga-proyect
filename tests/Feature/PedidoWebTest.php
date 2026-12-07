<?php

namespace Tests\Feature;

use App\Models\Caja;
use App\Models\Empleado;
use App\Models\Ingrediente;
use App\Models\Pedido;
use App\Models\Pizza;
use App\Models\Tamano;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/** Pedido en línea para recoger: por confirmar → confirmar o rechazar. */
class PedidoWebTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function cajero(): Empleado
    {
        return Empleado::where('usuario', 'cajero')->first();
    }

    private function tam(string $nombre): int
    {
        return Tamano::where('nombre', $nombre)->value('id_tamano');
    }

    private function pizza(string $nombre): int
    {
        return Pizza::where('nombre', $nombre)->value('id_pizza');
    }

    private function stock(string $nombre): float
    {
        return (float) Ingrediente::where('nombre', $nombre)->value('stock');
    }

    private function pedirWeb(string $telefono, array $items): \Illuminate\Testing\TestResponse
    {
        return $this->from('/')->post('/pedir', ['nombre' => 'Cliente de prueba', 'telefono' => $telefono, 'items' => $items]);
    }

    public function test_pedido_web_queda_por_confirmar_sin_descontar_stock(): void
    {
        $mozzarella = $this->stock('Mozzarella');

        $r = $this->pedirWeb('7712-0000', [$this->pizza('Margarita') => [$this->tam('Mediana') => 2]]);

        $pedido = Pedido::latest('id_pedido')->first();
        $r->assertRedirect(URL::signedRoute('seguimiento', $pedido));
        $this->assertSame('por_confirmar', $pedido->estado);
        $this->assertSame('web', $pedido->origen);
        $this->assertNull($pedido->id_empleado);
        $this->assertSame($mozzarella, $this->stock('Mozzarella'));   // todavía no aparta ingredientes
    }

    public function test_al_confirmar_se_descuenta_el_stock_y_pasa_a_cocina(): void
    {
        $this->pedirWeb('7712-0000', [$this->pizza('Margarita') => [$this->tam('Mediana') => 2]]);
        $pedido = Pedido::latest('id_pedido')->first();
        $mozzarella = $this->stock('Mozzarella');

        $this->actingAs($this->cajero())->post("/pedidos/{$pedido->id_pedido}/confirmar")->assertSessionHasNoErrors();

        $pedido->refresh();
        $this->assertSame('nuevo', $pedido->estado);
        $this->assertSame($this->cajero()->id_empleado, $pedido->id_empleado);
        $this->assertEqualsWithDelta($mozzarella - 0.4, $this->stock('Mozzarella'), 0.0001);
    }

    public function test_rechazar_un_pedido_web_no_toca_el_stock(): void
    {
        $pedido = Pedido::where('estado', 'por_confirmar')->first();   // del seeder (Jorge)
        $masa = $this->stock('Masa familiar');

        $this->actingAs($this->cajero())->post("/pedidos/{$pedido->id_pedido}/anular", ['motivo' => 'Pedido de prueba']);

        $this->assertSame('anulado', $pedido->fresh()->estado);
        $this->assertSame($masa, $this->stock('Masa familiar'));
    }

    public function test_con_la_pizzeria_cerrada_no_se_reciben_pedidos_web(): void
    {
        Caja::whereNull('fecha_cierre')->update(['fecha_cierre' => now(), 'monto_esperado' => 0, 'monto_contado' => 0]);
        $antes = Pedido::count();

        $this->pedirWeb('7712-0000', [$this->pizza('Margarita') => [$this->tam('Mediana') => 1]])
            ->assertRedirect('/')->assertSessionHasErrors('negocio');
        $this->assertSame($antes, Pedido::count());
    }

    public function test_un_telefono_no_puede_tener_mas_de_dos_pedidos_web_esperando(): void
    {
        $items = [$this->pizza('Margarita') => [$this->tam('Personal') => 1]];
        $this->pedirWeb('7790-4411', $items)->assertSessionHasNoErrors();   // Jorge ya tenía 1: este es el 2.º
        $this->pedirWeb('7790 4411', $items)->assertSessionHasErrors('negocio');   // el 3.º se rechaza (mismo número)
    }

    public function test_el_seguimiento_solo_se_abre_con_el_enlace_firmado(): void
    {
        $pedido = Pedido::where('estado', 'por_confirmar')->first();

        $this->get("/seguimiento/{$pedido->id_pedido}")->assertForbidden();
        $this->get(URL::signedRoute('seguimiento', $pedido))->assertOk()->assertSee('Pedido #' . $pedido->id_pedido);
    }
}
