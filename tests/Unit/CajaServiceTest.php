<?php

namespace Tests\Unit;

use App\Exceptions\CajaCerradaException;
use App\Exceptions\NegocioException;
use App\Models\Caja;
use App\Models\Empleado;
use App\Services\CajaService;
use Tests\TestCase;
use Tests\Fakes\FakeCajaRepository;
use Tests\Fakes\FakePagoRepository;

class CajaServiceTest extends TestCase
{
    private FakePagoRepository $pagos;
    private FakeCajaRepository $cajas;
    private CajaService $servicio;
    private Empleado $laura;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pagos = new FakePagoRepository();
        $this->cajas = new FakeCajaRepository();
        $this->servicio = new CajaService($this->cajas, $this->pagos);
        $this->laura = new Empleado(['nombre' => 'Laura']);
        $this->laura->id_empleado = 1;
    }

    private function cajaConVentas(): Caja
    {
        $caja = new Caja(['monto_inicial' => 140, 'fecha_apertura' => now()]);
        $caja->id_caja = 1;
        // dio 100 por un pedido de 15 (se aplican 15) y pagó 50 exacto otro
        $this->pagos->pagos[] = ['id_caja' => 1, 'metodo_pago' => 'efectivo', 'monto' => 15.0];
        $this->pagos->pagos[] = ['id_caja' => 1, 'metodo_pago' => 'efectivo', 'monto' => 50.0];
        $this->pagos->pagos[] = ['id_caja' => 1, 'metodo_pago' => 'qr', 'monto' => 75.0];
        return $caja;
    }

    public function test_esperado_es_inicial_mas_efectivo_aplicado_sin_el_qr(): void
    {
        $this->assertSame(205.0, $this->servicio->calcularEsperado($this->cajaConVentas()));
    }

    public function test_cierre_con_faltante_exige_observacion(): void
    {
        $this->expectException(NegocioException::class);
        $this->servicio->cerrar($this->cajaConVentas(), 200);
    }

    public function test_cierre_con_faltante_y_observacion_registra_la_diferencia(): void
    {
        $caja = $this->servicio->cerrar($this->cajaConVentas(), 200, 'Faltó cambio');

        $this->assertFalse($caja->estaAbierta());
        $this->assertSame(-5.0, $caja->diferencia());
    }

    public function test_sin_caja_abierta_no_se_puede_vender(): void
    {
        $this->expectException(CajaCerradaException::class);
        $this->servicio->cajaAbierta($this->laura);
    }

    public function test_el_negocio_esta_abierto_solo_con_una_caja_abierta(): void
    {
        $this->assertFalse($this->servicio->negocioAbierto());   // sin caja: la página no recibe pedidos web
        $this->servicio->abrir($this->laura, 100);
        $this->assertTrue($this->servicio->negocioAbierto());
    }

    public function test_no_se_abren_dos_cajas_a_la_vez(): void
    {
        $this->servicio->abrir($this->laura, 140);
        $this->expectException(NegocioException::class);
        $this->servicio->abrir($this->laura, 100);
    }
}
