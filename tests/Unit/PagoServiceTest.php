<?php

namespace Tests\Unit;

use App\Exceptions\PagoInvalidoException;
use App\Models\Caja;
use App\Models\Pedido;
use App\Services\CajaService;
use App\Services\PagoService;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;
use Tests\Fakes\FakeCajaRepository;
use Tests\Fakes\FakePagoRepository;

/** Pruebas de caja blanca de PagoService con repositorios falsos (sin base de datos). */
class PagoServiceTest extends TestCase
{
    private FakePagoRepository $pagos;
    private PagoService $servicio;
    private Caja $caja;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pagos = new FakePagoRepository();
        $this->servicio = new PagoService($this->pagos, new CajaService(new FakeCajaRepository(), $this->pagos));
        $this->caja = new Caja(['monto_inicial' => 140]);
        $this->caja->id_caja = 1;
    }

    private function pedido(float $total): Pedido
    {
        $p = new class extends Pedido {
            public function load($relations) { return $this; }   // sin BD
        };
        $p->id_pedido = 10;
        $p->total = $total;
        $p->estado = 'nuevo';
        $p->setRelation('pagos', new Collection());
        return $p;
    }

    public function test_cambio_de_un_billete_de_100_para_15(): void
    {
        $this->assertSame(85.0, $this->servicio->calcularCambio(15, 100));
    }

    public function test_pago_mixto_qr_mas_efectivo_calcula_el_cambio(): void
    {
        $r = $this->servicio->aplicar($this->pedido(75), ['qr' => 40, 'efectivo_recibido' => 50], $this->caja);

        $this->assertSame(15.0, $r->cambio);
        $this->assertSame(35.0, $r->efectivoAplicado);
        $this->assertSame(0.0, $r->saldo);
        $this->assertCount(2, $this->pagos->pagos);                  // un pago QR y uno en efectivo
        $this->assertSame(50.0, $this->pagos->pagos[1]['monto_recibido']);
    }

    public function test_pago_insuficiente_deja_saldo_pendiente(): void
    {
        $r = $this->servicio->aplicar($this->pedido(75), ['efectivo_recibido' => 50], $this->caja);

        $this->assertSame(25.0, $r->saldo);
        $this->assertSame(0.0, $r->cambio);
    }

    public function test_qr_mayor_al_total_se_rechaza(): void
    {
        $this->expectException(PagoInvalidoException::class);
        $this->servicio->aplicar($this->pedido(75), ['qr' => 80], $this->caja);
    }

    public function test_un_pedido_ya_pagado_no_se_cobra_otra_vez(): void
    {
        $pedido = $this->pedido(28.5);
        $pedido->setRelation('pagos', new Collection([new \App\Models\Pago(['monto' => 28.5, 'metodo_pago' => 'efectivo'])]));

        $this->expectException(PagoInvalidoException::class);
        $this->expectExceptionMessage('ya está pagado');
        $this->servicio->aplicar($pedido, ['efectivo_recibido' => 50], $this->caja);   // p. ej. al volver «atrás» y cobrar de nuevo
    }

    public function test_avisa_si_el_cambio_supera_el_efectivo_de_la_caja(): void
    {
        $this->caja->monto_inicial = 100;   // en el cajón hay 100 y el cambio es 185
        $r = $this->servicio->aplicar($this->pedido(15), ['efectivo_recibido' => 200], $this->caja);

        $this->assertTrue($r->cambioInsuficiente);
        $this->assertSame(185.0, $r->cambio);
    }
}
