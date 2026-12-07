<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Empleado;
use App\Models\Pedido;
use App\Models\Tamano;
use App\Services\ReporteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Puntos por visita, mejores clientes, alta rápida de cliente y «nombre para llamar». */
class ClientesPuntosTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function cajero(): Empleado
    {
        return Empleado::where('usuario', 'cajero')->first();
    }

    public function test_cada_pedido_entregado_suma_un_punto_sin_importar_el_monto(): void
    {
        $carlos = Cliente::where('nombre', 'Carlos Pérez')->first();
        $antes = $carlos->puntos();
        $pedido = fn (float $total, string $estado) => Pedido::create(['id_cliente' => $carlos->id_cliente, 'id_empleado' => 1,
            'origen' => 'mostrador', 'fecha' => now(), 'descuento' => 0, 'total' => $total, 'estado' => $estado]);

        $pedido(120.00, 'entregado');   // visita al mediodía, pedido grande: +1
        $pedido(8.50, 'entregado');     // vuelve en la noche, pedido chico: +1
        $pedido(500.00, 'anulado');     // anulado: no suma
        $pedido(30.00, 'en_horno');     // todavía no entregado: no suma

        $this->assertSame($antes + 2, $carlos->fresh()->puntos());
    }

    public function test_el_cliente_mostrador_no_acumula_puntos(): void
    {
        $this->assertSame(0, Cliente::where('nombre', Cliente::MOSTRADOR)->first()->puntos());
    }

    public function test_mejores_clientes_son_tres_registrados_ordenados_por_consumo(): void
    {
        $top = app(ReporteService::class)->mejoresClientes(now()->subDays(60), now());

        $this->assertCount(3, $top);
        $this->assertNotContains(Cliente::MOSTRADOR, $top->pluck('cliente.nombre'));
        $this->assertGreaterThanOrEqual($top[1]['consumo'], $top[0]['consumo']);
        $this->assertGreaterThanOrEqual($top[2]['consumo'], $top[1]['consumo']);
    }

    public function test_alta_rapida_no_duplica_un_telefono_ya_registrado(): void
    {
        $antes = Cliente::count();

        $this->actingAs($this->cajero())->postJson('/clientes/rapido', ['nombre' => 'Pedro Nuevo', 'telefono' => '7000-1111'])->assertCreated();
        $this->actingAs($this->cajero())->postJson('/clientes/rapido', ['nombre' => 'Otro nombre', 'telefono' => '70001111'])
            ->assertOk()->assertJson(['nombre' => 'Pedro Nuevo', 'existia' => true]);

        $this->assertSame($antes + 1, Cliente::count());
    }

    public function test_venta_sin_registrar_guarda_el_nombre_para_llamar(): void
    {
        $mostrador = Cliente::where('nombre', Cliente::MOSTRADOR)->value('id_cliente');
        $mediana = Tamano::where('nombre', 'Mediana')->value('id_tamano');

        $this->actingAs($this->cajero())->post('/pedidos', ['id_cliente' => $mostrador, 'nombre_referencia' => 'Juan',
            'items' => [1 => [$mediana => 1]], 'pagos' => ['qr' => 8.5]]);

        $pedido = Pedido::latest('id_pedido')->first();
        $this->assertSame('Juan', $pedido->nombre_referencia);
        $this->assertSame('Cliente mostrador · Juan', $pedido->clienteTexto());
    }

    public function test_pedidos_muestra_mostrador_y_web_en_la_misma_pantalla(): void
    {
        $this->actingAs($this->cajero())->get('/pedidos')
            ->assertOk()->assertSee('Mostrador')->assertSee('Web (para recoger)')->assertSee('Jorge Antelo');
    }
}
