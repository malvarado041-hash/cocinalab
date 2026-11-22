<?php

namespace Tests\Feature;

use App\Models\Ajuste;
use App\Models\AlmacenProducto;
use App\Models\Caja;
use App\Models\Mesa;
use App\Models\Proveedor;
use App\Models\User;
use Database\Seeders\RestauranteDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SistemasAccesoTotalTest extends TestCase
{
    use RefreshDatabase;

    public function test_sistemas_aprueba_compras_y_conteos_y_supervisa_personal_y_finanzas(): void
    {
        $this->seed(RestauranteDemoSeeder::class);
        $sys = User::where('role', 'sistemas')->firstOrFail();
        $almacen = User::where('role', 'almacen')->firstOrFail();
        $mesero = User::where('role', 'mesero')->firstOrFail();
        $producto = AlmacenProducto::where('nombre', '[DEMO] Servilletas con stock bajo')->firstOrFail();
        $saldo = (float) $producto->stock;
        $datos = ['producto_id' => $producto->id, 'teorico' => $saldo, 'real' => $saldo + 1, 'motivo' => 'Conteo autorizado por Sistemas'];
        $this->actingAs($almacen)->post(route('admin.existencias.contar'), $datos)->assertRedirect();
        $solicitud = DB::table('solicitudes_conteo')->latest('id')->value('id');
        $this->actingAs($sys)->get(route('admin.existencias.index'))->assertOk()->assertSee('Aprobar y conciliar')->assertSee('Conciliar conteo');
        $this->put(route('admin.existencias.aprobar', $solicitud))->assertRedirect();
        $this->assertEquals($saldo + 1, $producto->fresh()->stock);
        $datos['teorico'] = $saldo + 1;
        $datos['real'] = $saldo + 2;
        $this->post(route('admin.existencias.contar'), $datos)->assertRedirect();
        $this->assertEquals($saldo + 2, $producto->fresh()->stock);
        $this->assertDatabaseCount('solicitudes_conteo', 1);

        $orden = DB::table('ordenes_compra')->where('estado', 'solicitada')->value('id');
        $this->put(route('admin.compras.aprobar', $orden))->assertRedirect();
        $this->assertDatabaseHas('ordenes_compra', ['id' => $orden, 'estado' => 'aprobada']);
        $this->put(route('admin.configuracion.update'), ['nombre_restaurante' => 'Restaurante de Sistemas', 'moneda' => 'MXN', 'zona_horaria' => 'America/Tijuana'])->assertRedirect();
        $this->assertSame('Restaurante de Sistemas', Ajuste::valor('nombre_restaurante'));

        $this->post(route('admin.personal.turno'), ['user_id' => $mesero->id, 'area' => 'Supervisión Sistemas', 'inicio' => now()->addDays(5)->format('Y-m-d').'T08:00', 'fin' => now()->addDays(5)->format('Y-m-d').'T16:00'])->assertRedirect();
        $turno = DB::table('turnos_personal')->where('area', 'Supervisión Sistemas')->value('id');
        $this->get(route('admin.personal.index'))->assertOk()->assertSee('Supervisión Sistemas')->assertSee('Entregar propinas en efectivo');
        $this->put(route('admin.personal.cancelar', $turno), ['motivo' => 'Reorganización autorizada'])->assertRedirect();
        $this->post(route('admin.personal.incidencia'), ['user_id' => $mesero->id, 'fecha' => Ajuste::hoy(), 'tipo' => 'permiso', 'detalle' => 'Permiso autorizado por Sistemas'])->assertRedirect();

        $this->post(route('admin.caja.abrir'), ['fondo' => 100])->assertRedirect();
        $origen = Caja::whereNotNull('cerrada_at')->firstOrFail();
        $this->post(route('admin.personal.propina'), ['caja_origen_id' => $origen->id, 'user_id' => $mesero->id, 'importe' => 1, 'referencia' => 'PROPINA-SISTEMAS'])->assertRedirect();
        $this->assertDatabaseHas('repartos_propinas', ['user_id' => $mesero->id, 'importe' => 1]);
        $this->post(route('admin.finanzas.gasto'), ['fecha' => Ajuste::hoy(), 'categoria' => 'General', 'importe' => 5, 'descripcion' => 'Gasto aprobado por Sistemas', 'referencia' => 'GASTO-SISTEMAS'])->assertRedirect();
        $this->put(route('admin.finanzas.revisar', $origen), ['revision' => 'Cierre revisado por Sistemas'])->assertRedirect();
        $this->get(route('admin.finanzas.index'))->assertOk()->assertSee('Cierre revisado por Sistemas')->assertSee('[DEMO]');

        $mesa = Mesa::where('nombre', 'DEMO S2')->firstOrFail();
        $this->get(route('admin.mesas.index'))->assertOk()->assertSee($sys->name);
        $cuenta = \App\Models\Comanda::create(['mesa' => $mesa->nombre, 'mesa_id' => $mesa->id, 'mesero_id' => $mesero->id, 'tipo' => 'mesa']);
        $this->put(route('admin.mesas.asignar', $cuenta), ['mesero_id' => $sys->id])->assertRedirect();
        $this->assertEquals($sys->id, $cuenta->fresh()->mesero_id);
    }

    public function test_sistemas_inactivo_o_pendiente_no_obtiene_acceso_privilegiado(): void
    {
        foreach (['pendiente', 'inactivo'] as $estado) {
            $sys = User::factory()->create(['role' => 'sistemas', 'status' => $estado]);
            $this->actingAs($sys)->get(route('admin.dashboard'))->assertRedirect(route('login'));
            $this->assertGuest();
            $this->actingAs($sys)->post(route('admin.caja.abrir'), ['fondo' => 100])->assertRedirect(route('login'));
            $this->assertGuest();
        }
        $this->assertDatabaseCount('cajas', 0);
    }
}
