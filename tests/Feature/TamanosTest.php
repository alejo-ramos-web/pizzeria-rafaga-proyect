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

/** Tamaños (masa del tamaño + receta × factor), «agotada hoy» y compras que suben el stock. */
class TamanosTest extends TestCase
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

    public function test_una_familiar_gasta_su_masa_y_la_receta_por_uno_y_medio(): void
    {
        $masa = $this->stock('Masa familiar');
        $pina = $this->stock('Piña');

        $this->actingAs($this->cajero())->post('/pedidos', ['id_cliente' => 1,
            'items' => [$this->pizza('Hawaiana') => [$this->tam('Familiar') => 1]], 'pagos' => ['qr' => 18]]);

        $this->assertSame(18.0, (float) Pedido::latest('id_pedido')->first()->total);    // precio de la familiar
        $this->assertEqualsWithDelta($masa - 1, $this->stock('Masa familiar'), 0.0001);
        $this->assertEqualsWithDelta($pina - 0.225, $this->stock('Piña'), 0.0001);       // 0.150 × 1.5
    }

    public function test_agotada_hoy_no_se_vende_y_manana_vuelve_sola(): void
    {
        $id = $this->pizza('Napolitana');
        $this->actingAs($this->cajero())->post("/menu-del-dia/{$id}/agotada");
        $this->assertTrue(Pizza::find($id)->agotadaHoy());

        $this->actingAs($this->cajero())->from('/pedidos/nuevo')
            ->post('/pedidos', ['id_cliente' => 1, 'items' => [$id => [$this->tam('Mediana') => 1]]])
            ->assertSessionHasErrors('negocio');

        $this->travel(1)->days();
        $this->assertFalse(Pizza::find($id)->agotadaHoy());
    }

    public function test_registrar_compra_suma_al_stock(): void
    {
        $admin = Empleado::where('usuario', 'admin')->first();
        $masa = Ingrediente::where('nombre', 'Masa mediana')->first();

        $this->actingAs($admin)->post("/ingredientes/{$masa->id_ingrediente}/comprar", ['cantidad' => 10, 'origen' => 'otro', 'lugar' => 'Preparadas en el local'])
            ->assertRedirect('/ingredientes');

        $this->assertEqualsWithDelta((float) $masa->stock + 10, (float) $masa->fresh()->stock, 0.0001);
    }
}
