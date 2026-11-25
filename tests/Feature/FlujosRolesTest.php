<?php

namespace Tests\Feature;

use App\Models\Ajuste;
use App\Models\AlmacenProducto;
use App\Models\Caja;
use App\Models\Comanda;
use App\Models\Mesa;
use App\Models\Proveedor;
use App\Models\Receta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FlujosRolesTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): User
    {
        return User::factory()->create(['role' => $rol, 'status' => 'activo', 'password' => 'ClavePrueba2026!']);
    }

    public function test_inicio_perfil_y_menu_de_cada_rol_respetan_sus_permisos(): void
    {
        $inicios = ['admin' => 'admin.dashboard', 'sistemas' => 'admin.sistemas', 'mesero' => 'admin.inicio', 'cocinero' => 'admin.cocina.index', 'capitan' => 'admin.salon.index', 'cajero' => 'admin.caja.index', 'almacen' => 'admin.almacen.index'];
        foreach ($inicios as $rol => $inicio) {
            $u = $this->usuario($rol);
            auth()->logout();
            $this->post(route('login.post'), ['Usuario' => $u->name, 'contrasena' => 'ClavePrueba2026!'])->assertRedirect(route($inicio));
            $pagina = $this->get(route($inicio))->assertOk()->assertSee(route('admin.profile.edit'), false);
            $dom = new \DOMDocument;
            @$dom->loadHTML($pagina->getContent());
            $xpath = new \DOMXPath($dom);
            foreach ($xpath->query('//nav[@id="sidebar-nav"]//a[@href]') as $a) {
                $this->get($a->getAttribute('href'))->assertOk();
            }
            foreach (config('restaurante.areas') as $area) {
                $permitido = in_array($rol, ['admin', 'sistemas'], true) || in_array($rol, $area['roles'], true);
                $this->getJson(route($area['ruta']))->assertStatus($permitido ? 200 : 403);
            }
            if (in_array($rol, ['mesero', 'cocinero', 'capitan', 'cajero', 'almacen'], true)) {
                $this->post(route('admin.personal.marcar'), ['accion' => 'entrada'])->assertRedirect();
                $this->post(route('admin.personal.marcar'), ['accion' => 'salida'])->assertRedirect();
                $this->assertDatabaseMissing('asistencias', ['user_id' => $u->id, 'salida' => null]);
            }
            $this->get(route('admin.profile.edit'))->assertOk();
            $payload = ['name' => $u->name, 'email' => $u->email, 'password' => 'NuevaClave2026!', 'password_confirmation' => 'NuevaClave2026!', 'role' => 'admin', 'status' => 'inactivo'];
            $this->put(route('admin.profile.update'), $payload)->assertSessionHasErrors('current_password');
            $this->put(route('admin.profile.update'), $payload + ['current_password' => 'ClavePrueba2026!'])->assertRedirect(route('admin.profile.edit'));
            $this->assertTrue(Hash::check('NuevaClave2026!', $u->fresh()->password));
            $this->assertSame($rol, $u->fresh()->role);
            $this->assertSame('activo', $u->fresh()->status);
        }
    }

    public function test_menu_de_almacen_solo_muestra_almacen_y_proveedores(): void
    {
        $pagina = $this->actingAs($this->usuario('almacen'))->get(route('admin.almacen.index'))->assertOk();
        $dom = new \DOMDocument;
        @$dom->loadHTML($pagina->getContent());
        $xpath = new \DOMXPath($dom);
        $enlaces = [];

        foreach ($xpath->query('//nav[@id="sidebar-nav"]//a[@href]') as $enlace) {
            $enlaces[] = $enlace->getAttribute('href');
        }

        $this->assertSame([
            route('admin.almacen.index'),
            route('admin.proveedores.index'),
        ], $enlaces);
    }

    public function test_menu_de_mesero_solo_muestra_mesas_comandas_y_salon(): void
    {
        $pagina = $this->actingAs($this->usuario('mesero'))->get(route('admin.inicio'))->assertOk();
        $dom = new \DOMDocument;
        @$dom->loadHTML($pagina->getContent());
        $xpath = new \DOMXPath($dom);
        $enlaces = [];

        foreach ($xpath->query('//nav[@id="sidebar-nav"]//a[@href]') as $enlace) {
            $enlaces[] = $enlace->getAttribute('href');
        }

        $this->assertSame([
            route('admin.mesas.index'),
            route('admin.comandas.index'),
            route('admin.salon.index'),
        ], $enlaces);
    }

    public function test_menu_de_cajero_solo_muestra_mesas_caja_comandas_y_salon(): void
    {
        $pagina = $this->actingAs($this->usuario('cajero'))->get(route('admin.caja.index'))->assertOk();
        $dom = new \DOMDocument;
        @$dom->loadHTML($pagina->getContent());
        $xpath = new \DOMXPath($dom);
        $enlaces = [];
        foreach ($xpath->query('//nav[@id="sidebar-nav"]//a[@href]') as $enlace) {
            $enlaces[] = $enlace->getAttribute('href');
        }
        $this->assertSame([
            route('admin.mesas.index'),
            route('admin.caja.index'),
            route('admin.comandas.index'),
            route('admin.salon.index'),
        ], $enlaces);
        $this->assertSame(['Mesas', 'Caja', 'Comandas', 'Salón y reservas'], array_map(
            fn ($enlace) => trim($enlace->textContent),
            iterator_to_array($xpath->query('//nav[@id="sidebar-nav"]//a[@href]'))
        ));
        $pagina->assertDontSee('data-tooltip="Ver sitio"', false)->assertSee('Cerrar sesión');
    }

    public function test_menu_de_capitan_solo_muestra_mesas_comandas_cocina_fichas_y_salon(): void
    {
        $pagina = $this->actingAs($this->usuario('capitan'))->get(route('admin.salon.index'))->assertOk();
        $dom = new \DOMDocument;
        @$dom->loadHTML($pagina->getContent());
        $xpath = new \DOMXPath($dom);
        $enlaces = iterator_to_array($xpath->query('//nav[@id="sidebar-nav"]//a[@href]'));
        $this->assertSame([
            route('admin.mesas.index'),
            route('admin.comandas.index'),
            route('admin.cocina.index'),
            route('admin.menu.fichas'),
            route('admin.salon.index'),
        ], array_map(fn ($enlace) => $enlace->getAttribute('href'), $enlaces));
        $this->assertSame(['Mesas', 'Comandas', 'Cocina', 'Fichas', 'Salón'], array_map(
            fn ($enlace) => trim($enlace->textContent), $enlaces
        ));
        $pagina->assertDontSee('data-tooltip="Ver sitio"', false)->assertSee('Cerrar sesión');
    }

    public function test_menu_de_sistemas_oculta_las_areas_solicitadas_sin_quitar_permisos(): void
    {
        $pagina = $this->actingAs($this->usuario('sistemas'))->get(route('admin.sistemas'))->assertOk();
        $dom = new \DOMDocument;
        @$dom->loadHTML($pagina->getContent());
        $xpath = new \DOMXPath($dom);
        $enlaces = array_map(fn ($enlace) => $enlace->getAttribute('href'), iterator_to_array(
            $xpath->query('//nav[@id="sidebar-nav"]//a[@href]')
        ));
        foreach (['admin.clientes.index', 'admin.mantenimiento.index', 'admin.personal.index', 'admin.finanzas.index', 'admin.existencias.index', 'admin.compras.index', 'admin.menu.index', 'admin.movimientos.index', 'admin.puesta-marcha', 'admin.tareas.index'] as $ruta) {
            $this->assertNotContains(route($ruta), $enlaces);
            $this->get(route($ruta))->assertOk();
        }
        foreach (['admin.menu.fichas', 'admin.reportes.ventas', 'admin.salon.index', 'admin.gerencia.index', 'admin.caja.index', 'admin.almacen.index'] as $ruta) {
            $this->assertContains(route($ruta), $enlaces);
        }
        $admin = $this->actingAs($this->usuario('admin'))->get(route('admin.dashboard'))->assertOk();
        foreach (config('restaurante.areas') as $area) {
            $admin->assertSee('href="'.route($area['ruta']).'"', false);
        }
    }

    public function test_mesero_libera_mesa_limpia_pero_no_edita_plano(): void
    {
        $u = $this->usuario('mesero');
        $m = Mesa::create(['nombre' => 'Mesa limpieza', 'capacidad' => 4, 'servicio' => 'limpieza']);
        $this->actingAs($u)->get(route('admin.salon.index'))->assertOk()->assertSee('Confirmar mesa limpia')->assertDontSee('action="'.route('admin.salon.mesa', $m).'"', false);
        $this->put(route('admin.salon.mesa', $m), ['pos_x' => 2, 'pos_y' => 2, 'servicio' => 'disponible'])->assertForbidden();
        $this->put(route('admin.salon.limpiar', $m))->assertRedirect();
        $this->assertSame('disponible', $m->fresh()->servicio);
        $this->get(route('admin.mesas.index'))->assertOk()->assertSee(route('admin.comandas.create', ['mesa_id' => $m->id]), false);
        $this->put(route('admin.salon.limpiar', $m))->assertStatus(422);
    }

    public function test_mesas_no_ofrecen_acciones_ajenas_al_rol_o_a_la_disponibilidad(): void
    {
        $mesero = $this->usuario('mesero');
        $otro = $this->usuario('mesero');
        $mesa = Mesa::create(['nombre' => 'Mesa ocupada', 'capacidad' => 4]);
        $libre = Mesa::create(['nombre' => 'Mesa libre', 'capacidad' => 4]);
        $cuenta = Comanda::create(['mesa' => $mesa->nombre, 'mesa_id' => $mesa->id, 'mesero_id' => $otro->id, 'tipo' => 'mesa']);
        $this->actingAs($mesero)->get(route('admin.mesas.index'))->assertOk()
            ->assertDontSee('href="'.route('admin.comandas.show', $cuenta).'"', false);
        $this->get(route('admin.comandas.show', $cuenta))->assertForbidden();
        DB::table('reservas')->insert(['mesa_id' => $libre->id, 'nombre' => 'Grupo actual', 'personas' => 2, 'inicio' => now()->subMinutes(5), 'fin' => now()->addHour(), 'estado' => 'confirmada']);
        $this->get(route('admin.salon.index'))->assertOk()
            ->assertDontSee('href="'.route('admin.comandas.create', ['mesa_id' => $mesa->id]).'"', false)
            ->assertDontSee('href="'.route('admin.comandas.create', ['mesa_id' => $libre->id]).'"', false);
        DB::table('reservas')->delete();
        $this->put(route('admin.salon.limpiar', $mesa))->assertStatus(422);
        $this->actingAs($this->usuario('cajero'))->get(route('admin.mesas.index'))->assertOk()
            ->assertSee('href="'.route('admin.comandas.create', ['mesa_id' => $libre->id]).'"', false)
            ->assertSee(route('admin.comandas.show', $cuenta), false);
    }

    public function test_cajero_accede_al_servicio_y_puede_recibir_mesas_asignadas(): void
    {
        $cajero = $this->usuario('cajero');
        $mesero = $this->usuario('mesero');
        $mesa = Mesa::create(['nombre' => 'Mesa de servicio caja', 'capacidad' => 4]);
        $cuenta = Comanda::create(['mesa' => $mesa->nombre, 'mesa_id' => $mesa->id, 'mesero_id' => $mesero->id, 'tipo' => 'mesa']);
        $this->actingAs($cajero)->get(route('admin.caja.index'))->assertOk()
            ->assertSee(route('admin.salon.index'), false)->assertSee(route('admin.comandas.index'), false);
        $this->get(route('admin.comandas.index'))->assertOk()->assertSee('Nueva cuenta');
        $this->get(route('admin.comandas.create'))->assertOk();
        $this->get(route('admin.comandas.edit', $cuenta))->assertOk();
        $this->get(route('admin.salon.index'))->assertOk()->assertDontSee('action="'.route('admin.salon.mesa', $mesa).'"', false);
        $this->put(route('admin.salon.mesa', $mesa), ['pos_x' => 2, 'pos_y' => 2, 'servicio' => 'disponible'])->assertForbidden();
        $this->post(route('admin.mesas.store'), ['nombre' => 'Mesa no autorizada', 'capacidad' => 4])->assertForbidden();
        $this->delete(route('admin.comandas.destroy', $cuenta))->assertForbidden();
        $this->get(route('admin.users.index'))->assertForbidden();
        $this->get(route('admin.inicio'))->assertOk()->assertSee('Mis mesas y pedidos');
        $this->post(route('admin.salon.espera'), ['nombre' => 'Grupo caja', 'personas' => 2])->assertRedirect();
        $this->assertDatabaseHas('lista_espera', ['nombre' => 'Grupo caja']);
        $this->post(route('admin.salon.reserva'), ['mesa_id' => $mesa->id, 'nombre' => 'Reserva caja', 'personas' => 2, 'inicio' => now()->addDays(2)->toIso8601String(), 'fin' => now()->addDays(2)->addHour()->toIso8601String()])->assertRedirect();
        $this->assertDatabaseHas('reservas', ['nombre' => 'Reserva caja']);
        $this->actingAs($this->usuario('capitan'))->get(route('admin.mesas.index'))->assertOk()
            ->assertViewHas('meseros', fn ($usuarios) => $usuarios->contains('id', $cajero->id));
        $this->put(route('admin.mesas.asignar', $cuenta), ['mesero_id' => $cajero->id])->assertRedirect();
        $this->assertSame($cajero->id, $cuenta->fresh()->mesero_id);
        $this->actingAs($cajero)->get(route('admin.inicio'))->assertOk()->assertSee($mesa->nombre);
    }

    public function test_tareas_asignadas_se_completan_por_cada_rol_operativo_y_capitan_verifica(): void
    {
        $capitan = $this->usuario('capitan');
        foreach (['mesero', 'cocinero', 'capitan', 'cajero', 'almacen'] as $rol) {
            $u = $this->usuario($rol);
            $otro = $this->usuario('mesero');
            $nombre = 'Limpieza asignada '.$rol;
            $this->actingAs($capitan)->post(route('admin.mantenimiento.tarea'), ['nombre' => $nombre, 'tipo' => 'limpieza', 'area' => 'Salón', 'responsable_id' => $u->id, 'frecuencia' => 'diaria', 'dia_semana' => 1])->assertRedirect();
            $this->post(route('admin.mantenimiento.generar'), ['fecha' => Ajuste::hoy()])->assertRedirect();
            $tarea = DB::table('tareas_operacion')->where('nombre', $nombre)->value('id');
            $id = DB::table('tarea_registros')->where('tarea_id', $tarea)->value('id');
            $this->actingAs($otro)->get(route('admin.tareas.index'))->assertOk()->assertDontSee($nombre);
            $this->put(route('admin.tareas.completar', $id), ['observaciones' => 'Intento no autorizado'])->assertForbidden();
            $this->actingAs($u)->get(route('admin.tareas.index'))->assertOk()->assertSee($nombre);
            $this->put(route('admin.tareas.completar', $id), ['observaciones' => 'Área limpia y revisada'])->assertRedirect();
            $this->assertDatabaseHas('tarea_registros', ['id' => $id, 'estado' => 'realizada', 'realizada_por' => $u->id]);
            $this->actingAs($capitan)->put(route('admin.mantenimiento.verificar', $id))->assertRedirect();
            $this->assertDatabaseHas('tarea_registros', ['id' => $id, 'estado' => 'verificada']);
        }
    }

    public function test_almacen_solicita_recibe_compra_y_envia_conteo_para_aprobacion(): void
    {
        $almacen = $this->usuario('almacen');
        $admin = $this->usuario('admin');
        $p = AlmacenProducto::create(['nombre' => 'Producto flujo', 'categoria' => 'ingrediente', 'subcategoria' => 'proteina_fresca', 'unidad' => 'kg', 'stock' => 0, 'precio_unitario' => 10]);
        $v = Proveedor::create(['nombre' => 'Proveedor flujo']);
        $this->actingAs($almacen)->post(route('admin.compras.crear'), ['proveedor_id' => $v->id, 'motivo' => 'Compra para servicio', 'lineas' => [['producto_id' => $p->id, 'cantidad' => 5, 'precio' => 10]]])->assertRedirect();
        $o = DB::table('ordenes_compra')->value('id');
        $l = DB::table('compra_lineas')->value('id');
        $this->put(route('admin.compras.aprobar', $o))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Compras por aprobar');
        $this->put(route('admin.compras.aprobar', $o))->assertRedirect();
        $this->actingAs($almacen)->post(route('admin.compras.recibir', $l), ['cantidad' => 5, 'referencia' => 'RECEPCION-ROL', 'lote' => 'LOTE-ROL'])->assertRedirect();
        $this->assertEquals(5, $p->fresh()->stock);
        $this->get(route('admin.existencias.index'))->assertOk()->assertSee('Enviar conteo a aprobación');
        $this->post(route('admin.existencias.contar'), ['producto_id' => $p->id, 'teorico' => 5, 'real' => 4, 'motivo' => 'Diferencia física comprobada'])->assertRedirect();
        $id = DB::table('solicitudes_conteo')->value('id');
        $this->assertEquals(5, $p->fresh()->stock);
        $this->put(route('admin.existencias.aprobar', $id))->assertForbidden();
        $this->actingAs($admin)->put(route('admin.existencias.aprobar', $id))->assertRedirect();
        $this->assertEquals(4, $p->fresh()->stock);
        $this->assertDatabaseHas('solicitudes_conteo', ['id' => $id, 'estado' => 'aprobada', 'aprobado_por' => $admin->id]);
        $this->put(route('admin.existencias.aprobar', $id))->assertStatus(422);
        $this->actingAs($almacen)->post(route('admin.existencias.contar'), ['producto_id' => $p->id, 'teorico' => 5, 'real' => 2, 'motivo' => 'Conteo desactualizado'])->assertRedirect();
        $pendiente = DB::table('solicitudes_conteo')->where('estado', 'pendiente')->value('id');
        $this->actingAs($admin)->put(route('admin.existencias.aprobar', $pendiente))->assertStatus(422);
        $this->assertEquals(4, $p->fresh()->stock);
        $this->assertDatabaseHas('solicitudes_conteo', ['id' => $pendiente, 'estado' => 'pendiente']);
    }

    public function test_capitan_gestiona_turno_y_reserva_sin_acceso_a_reparto_de_dinero(): void
    {
        $capitan = $this->usuario('capitan');
        $mesero = $this->usuario('mesero');
        $m = Mesa::create(['nombre' => 'Reserva capitán', 'capacidad' => 4]);
        $this->actingAs($capitan)->post(route('admin.personal.turno'), ['user_id' => $mesero->id, 'area' => 'Terraza', 'inicio' => '2027-01-01T09:00', 'fin' => '2027-01-01T17:00'])->assertRedirect();
        $this->get(route('admin.personal.index'))->assertOk()->assertSee($mesero->name)->assertSee('Terraza')->assertDontSee('Entregar propinas en efectivo');
        $this->post(route('admin.personal.propina'), [])->assertForbidden();
        $turno = DB::table('turnos_personal')->value('id');
        $this->actingAs($mesero)->get(route('admin.personal.index'))->assertOk()->assertSee('Terraza');
        $this->post(route('admin.personal.marcar'), ['accion' => 'entrada'])->assertRedirect();
        $this->post(route('admin.personal.marcar'), ['accion' => 'salida'])->assertRedirect();
        $this->actingAs($capitan)->put(route('admin.personal.cancelar', $turno), ['motivo' => 'Cambio de área acordado'])->assertRedirect();
        $this->post(route('admin.salon.reserva'), ['mesa_id' => $m->id, 'nombre' => 'Grupo capitán', 'personas' => 2, 'inicio' => '2027-01-01T12:00', 'fin' => '2027-01-01T13:00'])->assertRedirect();
        $reserva = DB::table('reservas')->value('id');
        $this->put(route('admin.salon.reserva-estado', $reserva), ['estado' => 'cancelada'])->assertRedirect();
        $this->assertDatabaseHas('reservas', ['id' => $reserva, 'estado' => 'cancelada']);
    }

    public function test_sistemas_gestiona_usuarios_restauraciones_y_operacion_completa(): void
    {
        $sys = $this->usuario('sistemas');
        $baja = $this->usuario('mesero');
        $baja->delete();
        $this->actingAs($sys)->get(route('admin.sistemas'))->assertOk();
        foreach (['users', 'almacen', 'proveedores', 'recetas', 'comandas'] as $modulo) {
            $this->get(route('admin.'.$modulo.'.trashed'))->assertOk();
        }
        $this->put(route('admin.users.restore', $baja->id))->assertRedirect();
        $this->assertNotSoftDeleted($baja);
        $producto = AlmacenProducto::create(['nombre' => 'Producto técnico', 'categoria' => 'ingrediente', 'subcategoria' => 'proteina_fresca', 'unidad' => 'kg', 'stock' => 0]);
        $proveedor = Proveedor::create(['nombre' => 'Proveedor técnico']);
        $receta = Receta::create(['Nombre' => 'Receta técnica']);
        foreach (['almacen' => $producto, 'proveedores' => $proveedor, 'recetas' => $receta] as $modulo => $registro) {
            $registro->delete();
            $this->get(route('admin.'.$modulo.'.trashed'))->assertOk()->assertSee(route('admin.sistemas'), false);
            $this->put(route('admin.'.$modulo.'.restore', $registro->id))->assertRedirect(route('admin.'.$modulo.'.trashed'));
            $this->assertNotSoftDeleted($registro);
        }
        foreach (['admin.caja.index', 'admin.dashboard', 'admin.compras.index', 'admin.gerencia.index'] as $ruta) {
            $this->get(route($ruta))->assertOk();
        }
        $this->post(route('admin.caja.abrir'), ['fondo' => 100])->assertRedirect();
        $this->get(route('admin.auditoria'))->assertOk();
    }

    public function test_cocina_consulta_fichas_y_cajero_no_ve_cajas_ajenas(): void
    {
        $cocina = $this->usuario('cocinero');
        Receta::create(['Nombre' => 'Ficha de cocina', 'Procedimiento' => 'Hornear durante veinte minutos', 'alergenos' => 'Leche y huevo']);
        $this->actingAs($cocina)->get(route('admin.menu.fichas'))->assertOk()->assertSee('Hornear durante veinte minutos')->assertSee('Leche y huevo');
        $this->post(route('admin.menu.crear'), [])->assertForbidden();
        $cajero = $this->usuario('cajero');
        $otro = $this->usuario('cajero');
        $propia = Caja::create(['user_id' => $cajero->id, 'fondo' => 100, 'cerrada_at' => now(), 'revision' => 'CIERRE-PROPIO']);
        Caja::create(['user_id' => $otro->id, 'fondo' => 100, 'cerrada_at' => now(), 'revision' => 'CIERRE-AJENO']);
        foreach ([$cajero, $otro] as $u) {
            DB::table('gastos_restaurante')->insert(['user_id' => $u->id, 'fecha' => Ajuste::hoy(), 'categoria' => 'General', 'importe' => 10, 'descripcion' => 'Gasto-'.$u->id, 'referencia' => 'G-'.$u->id]);
        }
        $this->actingAs($cajero)->get(route('admin.finanzas.index'))->assertOk()->assertSee('CIERRE-PROPIO')->assertDontSee('CIERRE-AJENO')->assertSee('Gasto-'.$cajero->id)->assertDontSee('Gasto-'.$otro->id);
        $this->put(route('admin.finanzas.revisar', $propia), ['revision' => 'No autorizado'])->assertForbidden();
        $this->actingAs($this->usuario('admin'))->get(route('admin.finanzas.index'))->assertOk()->assertSee('CIERRE-AJENO');
    }
}
