<?php

namespace Tests\Feature;

use App\Models\AlmacenProducto;
use App\Models\Caja;
use App\Models\Comanda;
use App\Models\Mesa;
use App\Models\Receta;
use App\Models\User;
use App\Services\CajaService;
use Database\Seeders\RestauranteDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class FlujoDemoTest extends TestCase
{
    use RefreshDatabase;

    public static function operadoresServicio(): array
    {
        return ['roles operativos' => [false], 'sistemas con acceso completo' => [true], 'cajero también atiende mesas' => [false, true]];
    }

    #[DataProvider('operadoresServicio')]
    public function test_flujo_demo_por_roles_cuatro_estaciones_ronda_cobro_y_ticket(bool $soloSistemas, bool $cajeroMesero = false): void
    {
        $this->seed(RestauranteDemoSeeder::class);
        $mesero = User::where('name', $soloSistemas ? 'DEMO Sistemas' : ($cajeroMesero ? 'DEMO Cajero' : 'DEMO Mesero'))->firstOrFail();
        $cocinero = User::where('name', $soloSistemas ? 'DEMO Sistemas' : 'DEMO Cocina')->firstOrFail();
        $cajero = User::where('name', $soloSistemas ? 'DEMO Sistemas' : 'DEMO Cajero')->firstOrFail();
        $mesa = Mesa::where('nombre', 'DEMO S1')->firstOrFail();
        $pollo = Receta::where('Nombre', '[DEMO] Pollo con arroz')->firstOrFail();
        $limonada = Receta::where('Nombre', '[DEMO] Limonada')->firstOrFail();
        $ensalada = Receta::where('Nombre', '[DEMO] Ensalada')->firstOrFail();
        $flan = Receta::where('Nombre', '[DEMO] Flan')->firstOrFail();
        $stock = AlmacenProducto::where('nombre', '[DEMO] Pechuga de pollo')->value('stock');
        $this->actingAs($mesero)->post(route('admin.comandas.store'), ['mesa_id' => $mesa->id, 'tipo' => 'mesa', 'comensales' => 2, 'notas' => 'DEMO prueba integral', 'items' => [['receta_id' => $pollo->id, 'cantidad' => 2], ['receta_id' => $limonada->id, 'cantidad' => 2], ['receta_id' => $ensalada->id, 'cantidad' => 1]]])->assertRedirect();
        $c = Comanda::where('mesa_id', $mesa->id)->firstOrFail();
        $this->assertSame($mesero->id, $c->mesero_id);
        $this->put(route('admin.comandas.enviar-cocina', $c))->assertRedirect();
        foreach ($c->items as $item) {
            $this->actingAs($cocinero)->put(route('admin.cocina.avanzar', $item), ['estado_actual' => 'pendiente'])->assertRedirect();
            $this->put(route('admin.cocina.avanzar', $item), ['estado_actual' => 'en_preparacion'])->assertRedirect();
        }
        $this->assertEqualsWithDelta((float) $stock - .4, (float) AlmacenProducto::where('nombre', '[DEMO] Pechuga de pollo')->value('stock'), .000001);
        $this->actingAs($mesero);
        if ($cajeroMesero) {
            foreach ($c->items as $item) {
                $this->put(route('admin.comandas.item-servir', [$c, $item]))->assertRedirect();
            }
            $this->assertSame('servida', $c->fresh()->estado);
        } else {
            $this->put(route('admin.comandas.marcar-servida', $c))->assertRedirect();
        }
        $this->get(route('admin.comandas.show', $c))->assertOk()->assertDontSee('Editar datos')->assertDontSee('Enviar platillos nuevos');
        $this->post(route('admin.comandas.items.store', $c), ['receta_id' => $flan->id, 'cantidad' => 1, 'comensal' => 2])->assertRedirect();
        $this->put(route('admin.comandas.enviar-cocina', $c))->assertRedirect();
        $item = $c->items()->where('receta_id', $flan->id)->firstOrFail();
        $this->actingAs($cocinero)->put(route('admin.cocina.avanzar', $item), ['estado_actual' => 'pendiente'])->assertRedirect();
        $this->put(route('admin.cocina.avanzar', $item), ['estado_actual' => 'en_preparacion'])->assertRedirect();
        $this->actingAs($mesero)->put(route('admin.comandas.marcar-servida', $c))->assertRedirect();
        $this->assertEquals(530, $c->fresh()->total);
        $this->actingAs($cajero)->post(route('admin.caja.abrir'), ['fondo' => 500])->assertRedirect();
        $payload = ['propina' => 53, 'pagos' => [['metodo' => 'efectivo', 'importe' => 583, 'recibido' => 600]]];
        $this->post(route('admin.caja.cobrar', $c), $payload)->assertRedirect(route('admin.caja.ticket', $c));
        $this->get(route('admin.caja.ticket', $c))->assertOk()->assertSee('TICKET DEMO')->assertSee('530.00')->assertSee('583.00')->assertSee('17.00');
        $this->assertSame('limpieza', $mesa->fresh()->servicio);
        $this->actingAs($mesero)->get(route('admin.mesas.index'))->assertOk()->assertSee('Pendiente de limpieza')->assertDontSee(route('admin.comandas.create', ['mesa_id' => $mesa->id]), false);
        $this->actingAs($cajero);
        $caja = Caja::where('user_id', $cajero->id)->whereNull('cerrada_at')->firstOrFail();
        $this->assertEquals(1083, app(CajaService::class)->esperado($caja));
        $this->post(route('admin.caja.cobrar', $c), $payload)->assertSessionHasErrors('pago');
        $this->assertDatabaseCount('cobros', 2);
        $this->put(route('admin.caja.cerrar', $caja), ['efectivo_contado' => 1083])->assertRedirect();
        $this->assertEquals(0, $caja->fresh()->diferencia);
        $this->actingAs($mesero)->put(route('admin.salon.limpiar', $mesa))->assertRedirect();
        $this->assertSame('disponible', $mesa->fresh()->servicio);
        $this->get(route('admin.mesas.index'))->assertOk()->assertSee(route('admin.comandas.create', ['mesa_id' => $mesa->id]), false);
    }

    public function test_mesas_reservadas_o_pendientes_de_limpieza_no_se_ofrecen_como_libres(): void
    {
        $u = User::factory()->create(['role' => 'admin', 'status' => 'activo']);
        $this->actingAs($u);
        $m = Mesa::create(['nombre' => 'Mesa reservada', 'capacidad' => 4]);
        $limpia = Mesa::create(['nombre' => 'Mesa para limpiar', 'capacidad' => 4, 'servicio' => 'limpieza']);
        DB::table('reservas')->insert(['mesa_id' => $m->id, 'nombre' => 'Reserva QA', 'personas' => 2, 'inicio' => now()->subMinutes(10), 'fin' => now()->addMinutes(50), 'estado' => 'confirmada', 'created_at' => now(), 'updated_at' => now()]);
        $this->get(route('admin.mesas.index'))->assertOk()->assertSee('Reservada')->assertSee('Pendiente de limpieza')->assertDontSee(route('admin.comandas.create', ['mesa_id' => $m->id]), false)->assertDontSee(route('admin.comandas.create', ['mesa_id' => $limpia->id]), false);
    }
}
