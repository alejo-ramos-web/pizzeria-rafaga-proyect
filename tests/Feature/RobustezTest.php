<?php

namespace Tests\Feature;

use App\Models\Caja;
use App\Models\Empleado;
use App\Models\Pedido;
use App\Models\Pizza;
use App\Models\Tamano;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/** Lo que hace un usuario real: recargar, volver atrás, doble clic, dejar la página abierta, escribir mal un dato. */
class RobustezTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function cajero(): Empleado
    {
        return Empleado::where('usuario', 'cajero')->first();
    }

    public function test_consultar_pedido_redirige_al_seguimiento(): void
    {
        $p = Pedido::where('origen', 'web')->where('estado', 'listo')->with('cliente')->firstOrFail();
        $this->post('/consultar', ['numero' => $p->id_pedido, 'telefono' => $p->cliente->telefono])
            ->assertRedirect(URL::signedRoute('seguimiento', $p));
    }

    public function test_consultar_con_telefono_equivocado_vuelve_al_menu_con_mensaje(): void
    {
        $p = Pedido::where('origen', 'web')->firstOrFail();
        $this->post('/consultar', ['numero' => $p->id_pedido, 'telefono' => '000'])
            ->assertRedirect(route('menu') . '#consulta')->assertSessionHasErrors('consulta');
    }

    public function test_recargar_consultar_no_da_error(): void
    {
        $this->get('/consultar')->assertRedirect(route('menu'));
    }

    public function test_doble_clic_no_registra_dos_pedidos(): void
    {
        $datos = ['id_cliente' => 1, '_unico' => 'prueba-doble-clic',
            'items' => [Pizza::where('nombre', 'Margarita')->value('id_pizza') => [Tamano::where('nombre', 'Mediana')->value('id_tamano') => 1]]];
        $antes = Pedido::count();
        $this->actingAs($this->cajero())->from('/pedidos/nuevo')->post('/pedidos', $datos);
        $this->actingAs($this->cajero())->from('/pedidos/nuevo')->post('/pedidos', $datos)->assertSessionHas('aviso');
        $this->assertSame($antes + 1, Pedido::count());
    }

    public function test_cerrar_caja_con_pendientes_pide_confirmacion(): void
    {
        $this->actingAs($this->cajero())->from('/caja')->post('/caja/cerrar', ['monto_contado' => 100])->assertSessionHasErrors('negocio');
        $this->assertNotNull(Caja::whereNull('fecha_cierre')->first());

        $this->actingAs($this->cajero())->from('/caja')->post('/caja/cerrar', ['monto_contado' => 100, 'cerrar_igual' => 1, 'observacion' => 'Prueba']);
        $this->assertNull(Caja::whereNull('fecha_cierre')->first());
    }

    public function test_pagina_inexistente_en_espanol(): void
    {
        $this->get('/no-existe-esta-pagina')->assertNotFound()->assertSee('Esta página no existe');
    }

    public function test_sesion_vencida_vuelve_al_formulario_con_aviso(): void
    {
        Route::middleware('web')->post('/_prueba-419', fn () => abort(419));
        $this->from('/login')->post('/_prueba-419', ['usuario' => 'cajero'])
            ->assertRedirect('/login')->assertSessionHas('aviso');
    }
}
