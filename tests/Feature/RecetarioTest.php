<?php

namespace Tests\Feature;

use App\Models\AlmacenProducto;
use App\Models\Receta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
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
    public function test_recetario_muestra_toda_la_galeria_y_la_imagen_anterior_sin_aviso_demo(): void
    {
        \App\Models\Ajuste::updateOrCreate(['clave' => 'demo_activo'], ['valor' => '1']);
        $cocinero = User::factory()->create(['role' => 'cocinero', 'status' => 'activo']);
        $galeria = Receta::create(['Nombre' => 'Receta con galería']);
        $segunda = $galeria->imagenes()->create(['path' => 'recetas/segunda.jpg', 'orden' => 1]);
        $primera = $galeria->imagenes()->create(['path' => 'recetas/primera.jpg', 'orden' => 0]);
        Receta::create(['Nombre' => 'Receta con foto anterior', 'Imagenes' => 'img/foto-anterior.jpg']);
        Receta::create(['Nombre' => 'Receta sin imagen']);
        $this->actingAs($cocinero)->get(route('admin.menu.fichas'))->assertOk()
            ->assertSee('src="'.route('recetas.imagenes.show', $primera).'"', false)
            ->assertSee('src="'.route('recetas.imagenes.show', $segunda).'"', false)
            ->assertSeeInOrder(['Ver imagen 1 de Receta con galería', route('recetas.imagenes.show', $primera), 'Ver imagen 2 de Receta con galería', route('recetas.imagenes.show', $segunda)])
            ->assertSee('src="'.asset('img/foto-anterior.jpg').'"', false)
            ->assertSee('Receta sin imagen')->assertSee('src="'.asset('img/01.jpg').'"', false)
            ->assertDontSee('ENTORNO DEMO')->assertDontSee('Datos ficticios de prueba');
    }

    public function test_recetario_entrega_las_imagenes_guardadas_sin_enlace_simbolico(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('recetas/platillo.jpg', 'contenido-de-imagen');
        $cocinero = User::factory()->create(['role' => 'cocinero', 'status' => 'activo']);
        $receta = Receta::create(['Nombre' => 'Platillo con foto']);
        $imagen = $receta->imagenes()->create(['path' => 'recetas/platillo.jpg', 'orden' => 0]);

        $this->actingAs($cocinero)->get(route('recetas.imagenes.show', $imagen))->assertOk();
    }

}
