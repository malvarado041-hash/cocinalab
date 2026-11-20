<?php

namespace Tests\Feature;

use App\Models\Ajuste;
use App\Models\AlmacenProducto;
use App\Models\Ingrediente;
use App\Models\Receta;
use App\Models\User;
use Database\Seeders\RestauranteDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RestauranteDemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_completa_pendientes_conserva_datos_validos_y_no_duplica_operaciones(): void
    {
        $r = Receta::create(['Nombre' => 'Receta anterior', 'TipoC' => 'Comida', 'precio_platillo' => 175, 'porciones' => 2]);
        $i = Ingrediente::create(['Nombre' => 'Ingrediente anterior sin vínculo']);
        $r->ingredientes()->attach($i->id, ['cantidad' => '2 tazas']);
        $this->seed(RestauranteDemoSeeder::class);
        $this->assertEquals(175, $r->fresh()->precio_platillo);
        $this->assertTrue($r->fresh()->costoEstimado()['completo']);
        $this->assertSame('1', Ajuste::valor('demo_activo'));
        $this->assertTrue(Hash::check(RestauranteDemoSeeder::PASSWORD, User::where('name', 'DEMO Mesero')->firstOrFail()->password));
        $u = User::where('name', 'DEMO Admin')->firstOrFail();
        $this->actingAs($u)->get(route('admin.puesta-marcha'))->assertOk()->assertViewHas('checks', fn ($checks) => ! in_array(false, $checks, true));
        $this->get(route('admin.reportes.inventario'))->assertOk()->assertViewHas('kpi', fn ($k) => $k['vencidos'] === 1 && $k['en7'] >= 1)->assertSee('DEMO-VENCIDO');
        $tablas = ['users', 'mesas', 'recetas', 'movimientos_inventario', 'traslados_inventario', 'producciones', 'compra_recepciones', 'cobros', 'movimientos_caja', 'tarea_registros'];
        $antes = collect($tablas)->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()])->all();
        $stocks = AlmacenProducto::pluck('stock', 'id')->all();
        $this->seed(RestauranteDemoSeeder::class);
        foreach ($antes as $tabla => $n) {
            $this->assertEquals($n, DB::table($tabla)->count(), $tabla);
        }
        $this->assertSame($stocks, AlmacenProducto::pluck('stock', 'id')->all());
    }
}
