<?php

namespace Tests\Feature;

use App\Models\Empleado;
use App\Models\Ingrediente;
use App\Models\Pedido;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** «No lo recogieron»: pedido web listo y sin pagar → anulado, sin devolver stock. */
class NoRecogidoTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function cajero(): Empleado
    {
        return Empleado::where('usuario', 'cajero')->first();
    }

    private function webListo(): Pedido
    {
        return Pedido::where('origen', 'web')->where('estado', 'listo')->firstOrFail();
    }

    public function test_web_listo_sin_pagar_se_anula_sin_devolver_stock(): void
    {
        $p = $this->webListo();
        $stock = Ingrediente::pluck('stock', 'id_ingrediente');

        $this->actingAs($this->cajero())->from('/pedidos')->post("/pedidos/{$p->id_pedido}/no-recogido")
            ->assertRedirect('/pedidos')->assertSessionHas('ok');

        $p->refresh();
        $this->assertSame('anulado', $p->estado);
        $this->assertSame(Pedido::NO_RECOGIDO, $p->motivo_anulacion);
        $this->assertEquals($stock, Ingrediente::pluck('stock', 'id_ingrediente'));
    }

    public function test_un_pedido_de_mostrador_no_se_marca(): void
    {
        $p = Pedido::where('origen', 'mostrador')->whereNotIn('estado', ['anulado'])->firstOrFail();
        $p->update(['estado' => 'listo']);
        $this->actingAs($this->cajero())->from('/pedidos')->post("/pedidos/{$p->id_pedido}/no-recogido")->assertSessionHasErrors('negocio');
        $this->assertSame('listo', $p->fresh()->estado);
    }

    public function test_un_pedido_ya_pagado_no_se_marca(): void
    {
        $p = $this->webListo();
        $p->pagos()->create(['metodo_pago' => 'qr', 'monto' => 1, 'fecha_pago' => now(), 'id_caja' => \App\Models\Caja::whereNull('fecha_cierre')->value('id_caja')]);
        $this->actingAs($this->cajero())->from('/pedidos')->post("/pedidos/{$p->id_pedido}/no-recogido")->assertSessionHasErrors('negocio');
        $this->assertSame('listo', $p->fresh()->estado);
    }

    public function test_la_cocina_no_puede(): void
    {
        $p = $this->webListo();
        $this->actingAs(Empleado::where('usuario', 'cocina')->first())->post("/pedidos/{$p->id_pedido}/no-recogido")->assertForbidden();
    }
}
