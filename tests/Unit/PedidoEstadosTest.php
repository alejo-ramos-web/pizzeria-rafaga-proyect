<?php

namespace Tests\Unit;

use App\Models\Pedido;
use Tests\TestCase;

/** Máquina de estados del pedido. */
class PedidoEstadosTest extends TestCase
{
    private function pedido(string $estado): Pedido
    {
        return new Pedido(['estado' => $estado]);
    }

    public function test_un_pedido_nuevo_puede_ir_al_horno_o_anularse(): void
    {
        $this->assertTrue($this->pedido('nuevo')->puedePasarA('en_horno'));
        $this->assertTrue($this->pedido('nuevo')->puedePasarA('anulado'));
        $this->assertFalse($this->pedido('nuevo')->puedePasarA('entregado'));   // no puede saltar pasos
    }

    public function test_en_el_horno_ya_no_se_anula(): void
    {
        $this->assertFalse($this->pedido('en_horno')->puedePasarA('anulado'));
        $this->assertTrue($this->pedido('en_horno')->puedePasarA('listo'));
    }

    public function test_un_pedido_web_por_confirmar_solo_se_confirma_o_se_rechaza(): void
    {
        $this->assertTrue($this->pedido('por_confirmar')->puedePasarA('nuevo'));      // confirmar
        $this->assertTrue($this->pedido('por_confirmar')->puedePasarA('anulado'));    // rechazar
        $this->assertFalse($this->pedido('por_confirmar')->puedePasarA('en_horno'));  // no salta a cocina sin confirmar
    }

    public function test_entregado_y_anulado_son_estados_finales(): void
    {
        foreach (array_keys(Pedido::ESTADOS) as $destino) {
            $this->assertFalse($this->pedido('entregado')->puedePasarA($destino));
            $this->assertFalse($this->pedido('anulado')->puedePasarA($destino));
        }
    }
}
