<?php

namespace Tests\Feature;

use App\Models\AlmacenProducto;
use App\Models\Receta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecetarioTest extends TestCase
{
    use RefreshDatabase;

    public function test_cocinero_ve_altas_ediciones_y_bajas_de_administrador_y_sistemas(): void
    {
        $cocinero = User::factory()->create(['role' => 'cocinero', 'status' => 'activo']);
        $producto = AlmacenProducto::create(['nombre' => 'Verdura de la receta', 'categoria' => 'ingrediente', 'subcategoria' => 'verdura', 'unidad' => 'kg', 'stock' => 10]);
        // Las altas nuevas deben aparecer sin recorrer páginas de recetas anteriores.
        for ($i = 0; $i < 13; $i++) {
            Receta::create(['Nombre' => 'Anterior '.$i]);
        }
        foreach (['admin', 'sistemas'] as $rol) {
            $editor = User::factory()->create(['role' => $rol, 'status' => 'activo']);
            $datos = ['Nombre' => 'Zanahorias creadas por '.$rol, 'TipoC' => 'Comida', 'porciones' => 2, 'Procedimiento' => 'Cocinar las verduras y servir en dos porciones.', 'ingredientes' => [['almacen_producto_id' => $producto->id, 'cantidad_num' => 200, 'unidad' => 'g']]];
            $this->actingAs($editor)->post(route('admin.recetas.store'), $datos)->assertRedirect();
            $receta = Receta::where('Nombre', $datos['Nombre'])->firstOrFail();
            $this->actingAs($cocinero)->get(route('admin.menu.fichas'))->assertOk()
                ->assertViewHas('recetas', fn ($lista) => $lista->first()->id === $receta->id)
                ->assertSee($datos['Nombre'])->assertSee($datos['Procedimiento'])->assertSee($producto->nombre)
                ->assertDontSee(route('admin.recetas.edit', $receta), false);
            $datos['Procedimiento'] = 'Preparación actualizada por '.$rol.' para el cocinero.';
            $this->actingAs($editor)->put(route('admin.recetas.update', $receta), $datos)->assertRedirect();
            $this->actingAs($cocinero)->get(route('admin.menu.fichas', ['q' => $datos['Nombre']]))->assertOk()->assertSee($datos['Procedimiento']);
            $this->put(route('admin.recetas.update', $receta), $datos)->assertForbidden();
            $this->actingAs($editor)->delete(route('admin.recetas.destroy', $receta))->assertRedirect();
            $this->actingAs($cocinero)->get(route('admin.menu.fichas', ['q' => $datos['Nombre']]))->assertOk()
                ->assertViewHas('recetas', fn ($lista) => $lista->total() === 0)->assertSee('No se encontraron recetas con esa búsqueda.');
        }
        $this->assertEquals(10, $producto->fresh()->stock);
    }

    public function test_recetario_muestra_vacio_busqueda_y_paginacion_sin_ocultar_recetas_sin_precio(): void
    {
        $u = User::factory()->create(['role' => 'cocinero', 'status' => 'activo']);
        $this->actingAs($u)->get(route('admin.menu.fichas'))->assertOk()->assertSee('Todavía no hay recetas registradas.');
        for ($i = 1; $i <= 13; $i++) {
            Receta::create(['Nombre' => 'Receta publicada '.$i, 'precio_platillo' => null]);
        }
        $this->get(route('admin.menu.fichas', ['q' => 'Receta publicada']))->assertOk()
            ->assertViewHas('recetas', fn ($lista) => $lista->total() === 13 && $lista->count() === 12)
            ->assertSee('Receta publicada 13')->assertSee('q=Receta%20publicada', false);
        $this->get(route('admin.menu.fichas', ['q' => 'Receta publicada', 'page' => 2]))->assertOk()
            ->assertViewHas('recetas', fn ($lista) => $lista->count() === 1 && $lista->first()->Nombre === 'Receta publicada 1');
    }
}
