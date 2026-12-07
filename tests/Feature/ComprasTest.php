<?php

namespace Tests\Feature;

use App\Models\Empleado;
use App\Models\Ingrediente;
use App\Models\Proveedor;
use App\Models\Reposicion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Compras de ingredientes: a un proveedor o en el mercado, con costo opcional, historial y gasto en reportes. */
class ComprasTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function admin(): Empleado
    {
        return Empleado::where('usuario', 'admin')->first();
    }

    private function ing(string $nombre): Ingrediente
    {
        return Ingrediente::where('nombre', $nombre)->first();
    }

    public function test_compra_en_el_mercado_guarda_lugar_costo_y_quien(): void
    {
        $tomate = $this->ing('Tomate');
        $this->actingAs($this->admin())->post("/ingredientes/{$tomate->id_ingrediente}/comprar",
            ['cantidad' => 2.5, 'origen' => 'otro', 'lugar' => 'Mercado Yapacaní', 'costo' => 17.5])->assertRedirect('/ingredientes');

        $c = Reposicion::latest('id_reposicion')->first();
        $this->assertNull($c->id_proveedor);
        $this->assertSame('Mercado Yapacaní', $c->dondeTexto());
        $this->assertEqualsWithDelta(17.5, (float) $c->costo, 0.001);
        $this->assertSame($this->admin()->id_empleado, $c->id_empleado);
        $this->assertEqualsWithDelta((float) $tomate->stock + 2.5, (float) $tomate->fresh()->stock, 0.0001);
    }

    public function test_compra_a_proveedor_sin_costo(): void
    {
        $queso = $this->ing('Mozzarella');
        $prov = Proveedor::where('nombre', 'Lácteos del Valle')->first();
        $this->actingAs($this->admin())->post("/ingredientes/{$queso->id_ingrediente}/comprar",
            ['cantidad' => 3, 'origen' => 'proveedor:' . $prov->id_proveedor, 'lugar' => 'esto se ignora'])->assertRedirect('/ingredientes');

        $c = Reposicion::latest('id_reposicion')->first();
        $this->assertSame($prov->id_proveedor, $c->id_proveedor);
        $this->assertNull($c->lugar);
        $this->assertNull($c->costo);
    }

    public function test_cantidad_cero_o_sin_lugar_no_se_registra(): void
    {
        $tomate = $this->ing('Tomate');
        $antes = Reposicion::count();
        $this->actingAs($this->admin())->from("/ingredientes/{$tomate->id_ingrediente}/comprar")
            ->post("/ingredientes/{$tomate->id_ingrediente}/comprar", ['cantidad' => 0, 'origen' => 'otro', 'lugar' => 'Mercado'])
            ->assertSessionHasErrors('cantidad');
        $this->actingAs($this->admin())->from("/ingredientes/{$tomate->id_ingrediente}/comprar")
            ->post("/ingredientes/{$tomate->id_ingrediente}/comprar", ['cantidad' => 1, 'origen' => 'otro', 'lugar' => ''])
            ->assertSessionHasErrors('negocio');
        $this->assertSame($antes, Reposicion::count());
        $this->assertEqualsWithDelta((float) $tomate->stock, (float) $tomate->fresh()->stock, 0.0001);
    }

    public function test_historial_y_gasto_en_reportes(): void
    {
        $this->actingAs($this->admin())->get('/compras')->assertOk()->assertSee('Mercado Yapacaní')->assertSee('Lácteos del Valle');
        $this->actingAs($this->admin())->get('/reportes')->assertOk()->assertSee('Gasto en compras');
    }

    public function test_el_cajero_no_registra_compras(): void
    {
        $cajero = Empleado::where('usuario', 'cajero')->first();
        $this->actingAs($cajero)->get('/compras')->assertForbidden();
    }

    public function test_no_se_borra_lo_que_esta_en_el_historial(): void
    {
        $tomate = $this->ing('Tomate');   // sin receta... pero con compras en el historial
        $tomate->pizzas()->detach();
        $this->actingAs($this->admin())->from('/ingredientes')->delete("/ingredientes/{$tomate->id_ingrediente}")->assertSessionHasErrors('negocio');
        $this->assertNotNull($tomate->fresh());
    }
}
