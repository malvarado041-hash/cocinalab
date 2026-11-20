<?php

namespace Tests\Feature;

use App\Models\Ajuste;
use App\Models\AlmacenProducto;
use App\Models\Caja;
use App\Models\Cobro;
use App\Models\Comanda;
use App\Models\EventoOperacion;
use App\Models\Ingrediente;
use App\Models\Mesa;
use App\Models\Proveedor;
use App\Models\Receta;
use App\Models\User;
use App\Services\CajaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RestauranteAreasTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $u = User::factory()->create(['role' => 'admin', 'status' => 'activo']);
        $this->actingAs($u);

        return $u;
    }

    private function receta(): Receta
    {
        $p = AlmacenProducto::create(['nombre' => 'Ingrediente QA', 'categoria' => 'ingrediente', 'subcategoria' => 'proteina_fresca', 'unidad' => 'kg', 'stock' => 10, 'precio_unitario' => 100]);
        $i = Ingrediente::where('almacen_producto_id', $p->id)->firstOrFail();
        $r = Receta::create(['Nombre' => 'Menú QA', 'TipoC' => 'Comida', 'porciones' => 2, 'precio_platillo' => 100]);
        $r->ingredientes()->attach($i->id, ['cantidad_num' => 400, 'unidad' => 'g', 'cantidad' => '400 g']);

        return $r;
    }

    public function test_reservas_rechazan_solapamientos_y_traslados_a_mesas_ocupadas(): void
    {
        $u = $this->admin();
        $m = Mesa::create(['nombre' => 'Terraza', 'capacidad' => 4]);
        $d = ['mesa_id' => $m->id, 'nombre' => 'Grupo', 'personas' => 3, 'inicio' => now()->addDay()->format('Y-m-d').'T12:00', 'fin' => now()->addDay()->format('Y-m-d').'T13:00'];
        $this->post(route('admin.salon.reserva'), $d)->assertRedirect();
        $this->post(route('admin.salon.reserva'), $d)->assertStatus(422);
        $this->assertDatabaseCount('reservas', 1);
        $a = Comanda::create(['mesa' => 'A', 'mesero_id' => $u->id, 'tipo' => 'mesa']);
        Comanda::create(['mesa' => 'B', 'mesa_id' => $m->id, 'mesero_id' => $u->id, 'tipo' => 'mesa']);
        $this->put(route('admin.salon.mover', $a), ['mesa_id' => $m->id])->assertStatus(422);
        $this->assertNull($a->fresh()->mesa_id);
        $this->get(route('admin.salon.index'))->assertOk();
    }

    public function test_segunda_ronda_conserva_servidos_y_no_reenvia_items(): void
    {
        $u = $this->admin();
        $r = $this->receta();
        $c = Comanda::create(['mesa' => 'Mesa QA', 'mesero_id' => $u->id, 'tipo' => 'mesa', 'estado' => 'servida']);
        $anterior = $c->items()->create(['receta_id' => $r->id, 'cantidad' => 1, 'precio_unitario' => 100, 'estado' => 'servido', 'enviada_at' => now()]);
        $this->post(route('admin.comandas.items.store', $c), ['receta_id' => $r->id, 'cantidad' => 2, 'comensal' => 2])->assertRedirect();
        $nuevo = $c->items()->latest('id')->first();
        $this->assertNull($nuevo->enviada_at);
        $this->assertSame('servido', $anterior->fresh()->estado);
        $this->put(route('admin.comandas.enviar-cocina', $c))->assertRedirect();
        $this->assertNotNull($nuevo->fresh()->enviada_at);
        $this->put(route('admin.comandas.enviar-cocina', $c))->assertStatus(422);
        $this->assertSame(300.0, $c->fresh()->total);
        $this->put(route('admin.comandas.item-cancelar', [$c, $nuevo]), ['motivo' => 'Error del pedido'])->assertRedirect();
        $this->assertSame(100.0, $c->fresh()->total);
    }

    public function test_menu_combo_y_produccion_consumen_composicion_y_registran_rendimiento(): void
    {
        $this->admin();
        $r = $this->receta();
        $this->post(route('admin.menu.crear'), ['nombre' => 'Combo QA', 'precio' => 250, 'clase' => 'combo', 'estacion' => 'barra', 'partes' => [['base_id' => $r->id, 'porciones' => 2]]])->assertRedirect();
        $combo = Receta::where('Nombre', 'Combo QA')->firstOrFail();
        $this->assertEquals(40, $combo->costoEstimado()['total']);
        $salida = AlmacenProducto::create(['nombre' => 'Preparado QA', 'categoria' => 'ingrediente', 'subcategoria' => 'proteina_fresca', 'unidad' => 'kg', 'stock' => 0]);
        $this->actingAs(User::factory()->create(['role' => 'cocinero', 'status' => 'activo']));
        $this->post(route('admin.menu.producir'), ['receta_id' => $r->id, 'producto_id' => $salida->id, 'porciones' => 2, 'cantidad_real' => 0.3, 'lote' => 'QA-1'])->assertRedirect();
        $this->assertEquals(0.3, $salida->fresh()->stock);
        $this->assertEquals(9.6, AlmacenProducto::where('nombre', 'Ingrediente QA')->firstOrFail()->stock);
        $this->post(route('admin.menu.producir'), ['receta_id' => $r->id, 'producto_id' => $salida->id, 'porciones' => 2, 'cantidad_real' => 0.3, 'lote' => 'QA-1'])->assertStatus(422);
        $this->get(route('admin.menu.index'))->assertOk();
    }

    public function test_compra_parcial_no_sobrerrecibe_y_devolucion_reduce_saldo(): void
    {
        $this->admin();
        $r = $this->receta();
        $p = AlmacenProducto::firstOrFail();
        $v = Proveedor::create(['nombre' => 'Proveedor QA']);
        $this->post(route('admin.compras.crear'), ['proveedor_id' => $v->id, 'motivo' => 'Reponer inventario', 'lineas' => [['producto_id' => $p->id, 'cantidad' => 5, 'precio' => 10]]])->assertRedirect();
        $o = DB::table('ordenes_compra')->first();
        $l = DB::table('compra_lineas')->first();
        $this->put(route('admin.compras.aprobar', $o->id))->assertRedirect();
        $d = ['cantidad' => 2, 'referencia' => 'REC-QA-1', 'lote' => 'QA-1'];
        $this->post(route('admin.compras.recibir', $l->id), $d)->assertRedirect();
        $this->assertEquals(12, $p->fresh()->stock);
        $this->assertDatabaseHas('ordenes_compra', ['id' => $o->id, 'estado' => 'parcial']);
        $this->post(route('admin.compras.recibir', $l->id), ['cantidad' => 4, 'referencia' => 'REC-QA-2', 'lote' => 'QA-2'])->assertStatus(422);
        $a = DB::table('compra_recepciones')->first();
        $this->post(route('admin.compras.devolver', $a->id), ['cantidad' => 1, 'motivo' => 'Producto dañado'])->assertRedirect();
        $this->assertEquals(11, $p->fresh()->stock);
        $this->post(route('admin.compras.pago'), ['proveedor_id' => $v->id, 'importe' => 11, 'referencia' => 'PAGO-1'])->assertStatus(422);
        $this->get(route('admin.compras.index'))->assertOk();
    }

    public function test_traslados_conservan_total_y_consumo_utiliza_area_y_conteo_rechaza_stock_desactualizado(): void
    {
        $u = $this->admin();
        $r = $this->receta();
        $p = AlmacenProducto::firstOrFail();
        $this->post(route('admin.existencias.ubicacion'), ['nombre' => 'Cocina QA', 'estacion' => 'caliente'])->assertRedirect();
        $a = DB::table('ubicaciones')->value('id');
        $this->post(route('admin.existencias.trasladar'), ['producto_id' => $p->id, 'destino_id' => $a, 'cantidad' => 2, 'motivo' => 'Servicio de cocina'])->assertRedirect();
        $this->assertEquals(10, $p->fresh()->stock);
        $this->assertDatabaseHas('existencias_area', ['ubicacion_id' => $a, 'cantidad' => 2]);
        $c = Comanda::create(['mesa' => 'QA', 'mesero_id' => $u->id, 'tipo' => 'mesa', 'estado' => 'en_cocina']);
        $it = $c->items()->create(['receta_id' => $r->id, 'cantidad' => 1, 'precio_unitario' => 100, 'estado' => 'en_preparacion', 'enviada_at' => now()]);
        $this->put(route('admin.cocina.avanzar', $it), ['estado_actual' => 'en_preparacion'])->assertRedirect();
        $this->assertEquals(9.8, $p->fresh()->stock);
        $this->assertEquals(1.8, DB::table('existencias_area')->value('cantidad'));
        $this->post(route('admin.existencias.contar'), ['producto_id' => $p->id, 'ubicacion_id' => $a, 'teorico' => 2, 'real' => 1, 'motivo' => 'Conteo físico'])->assertStatus(422);
        $this->post(route('admin.existencias.contar'), ['producto_id' => $p->id, 'ubicacion_id' => $a, 'teorico' => 1.8, 'real' => 1.5, 'motivo' => 'Conteo físico'])->assertRedirect();
        $this->assertEquals(9.5, $p->fresh()->stock);
        $this->get(route('admin.existencias.index'))->assertOk();
    }

    public function test_caja_propina_descuento_gasto_devolucion_y_arqueo_se_concilian(): void
    {
        $u = $this->admin();
        $r = $this->receta();
        $c = Comanda::create(['mesa' => 'QA', 'mesero_id' => $u->id, 'tipo' => 'mesa', 'estado' => 'servida']);
        $c->items()->create(['receta_id' => $r->id, 'cantidad' => 1, 'precio_unitario' => 100, 'estado' => 'servido']);
        $this->post(route('admin.caja.abrir'), ['fondo' => 100])->assertRedirect();
        $caja = Caja::firstOrFail();
        $this->put(route('admin.finanzas.descuento', $c), ['descuento' => 10, 'motivo' => 'Promoción autorizada'])->assertRedirect();
        $this->post(route('admin.caja.cobrar', $c), ['propina' => 10, 'pagos' => [['metodo' => 'efectivo', 'importe' => 100, 'recibido' => 100]]])->assertRedirect();
        $this->assertEquals(10, Cobro::sum('propina'));
        $this->post(route('admin.finanzas.movimiento'), ['tipo' => 'gasto', 'importe' => 20, 'motivo' => 'Compra de limpieza', 'referencia' => 'GASTO-QA'])->assertRedirect();
        $this->post(route('admin.finanzas.devolver', $c), ['metodo' => 'efectivo', 'importe' => 5, 'motivo' => 'Devolución parcial', 'referencia' => 'DEV-QA'])->assertRedirect();
        $this->assertEquals(175, app(CajaService::class)->esperado($caja));
        $this->post(route('admin.finanzas.devolver', $c), ['metodo' => 'efectivo', 'importe' => 96, 'motivo' => 'Exceso de devolución', 'referencia' => 'DEV-QA-2'])->assertStatus(422);
        $this->put(route('admin.caja.cerrar', $caja), ['denominaciones' => [10000 => 1, 5000 => 1, 2000 => 1, 500 => 1]])->assertRedirect();
        $this->assertEquals(0, $caja->fresh()->diferencia);
        $this->get(route('admin.finanzas.index'))->assertOk();
    }

    public function test_turnos_no_solapan_y_empleado_solo_marca_su_asistencia(): void
    {
        $this->admin();
        $empleado = User::factory()->create(['role' => 'mesero', 'status' => 'activo']);
        $d = ['user_id' => $empleado->id, 'area' => 'Terraza', 'inicio' => now()->addDay()->format('Y-m-d').'T10:00', 'fin' => now()->addDay()->format('Y-m-d').'T18:00'];
        $this->post(route('admin.personal.turno'), $d)->assertRedirect();
        $this->post(route('admin.personal.turno'), $d)->assertStatus(422);
        $this->actingAs($empleado)->post(route('admin.personal.marcar'), ['accion' => 'entrada'])->assertRedirect();
        $this->post(route('admin.personal.marcar'), ['accion' => 'entrada'])->assertStatus(422);
        $this->post(route('admin.personal.marcar'), ['accion' => 'salida'])->assertRedirect();
        $this->post(route('admin.personal.turno'), $d)->assertForbidden();
        $this->get(route('admin.personal.index'))->assertOk()->assertSee('Terraza');
    }

    public function test_limpieza_no_duplica_listas_y_temperatura_fuera_de_rango_abre_incidencia(): void
    {
        $u = $this->admin();
        $this->post(route('admin.mantenimiento.equipo'), ['nombre' => 'Refrigerador QA', 'area' => 'Cocina', 'temperatura_min' => 1, 'temperatura_max' => 5])->assertRedirect();
        $e = DB::table('equipos')->value('id');
        $this->post(route('admin.mantenimiento.temperatura'), ['equipo_id' => $e, 'temperatura' => 8])->assertRedirect();
        $this->assertDatabaseHas('incidencias_mantenimiento', ['equipo_id' => $e, 'prioridad' => 'alta', 'estado' => 'abierta']);
        $this->post(route('admin.mantenimiento.tarea'), ['nombre' => 'Lavar superficies', 'tipo' => 'limpieza', 'area' => 'Cocina', 'responsable_id' => $u->id, 'frecuencia' => 'diaria', 'dia_semana' => 1])->assertRedirect();
        foreach ([1, 2] as $x) {
            $this->post(route('admin.mantenimiento.generar'), ['fecha' => Ajuste::hoy()])->assertRedirect();
        }$this->assertDatabaseCount('tarea_registros', 1);
        $id = DB::table('tarea_registros')->value('id');
        $this->put(route('admin.mantenimiento.completar', $id), ['observaciones' => 'Superficies limpias'])->assertRedirect();
        $this->put(route('admin.mantenimiento.verificar', $id))->assertRedirect();
        $this->get(route('admin.mantenimiento.index'))->assertOk();
    }

    public function test_pedido_externo_cobra_envio_y_exige_pago_para_entregar(): void
    {
        $u = $this->admin();
        $r = $this->receta();
        $c = Comanda::create(['mesa' => 'Entrega QA', 'mesero_id' => $u->id, 'tipo' => 'llevar']);
        $item = $c->items()->create(['receta_id' => $r->id, 'cantidad' => 1, 'precio_unitario' => 100]);
        $this->post(route('admin.clientes.guardar'), ['nombre' => 'Cliente QA', 'consentimiento_contacto' => 0])->assertRedirect();
        $cl = DB::table('clientes')->value('id');
        $this->post(route('admin.clientes.pedido'), ['comanda_id' => $c->id, 'cliente_id' => $cl, 'canal' => 'reparto', 'direccion' => 'Dirección ficticia', 'cargo_envio' => 20, 'referencia' => 'EXT-QA'])->assertRedirect();
        $p = DB::table('pedidos_externos')->value('id');
        $this->assertEquals(120, $c->fresh()->total);
        $this->put(route('admin.clientes.avanzar', $p), ['estado' => 'preparando'])->assertStatus(422);
        $this->put(route('admin.comandas.enviar-cocina', $c))->assertRedirect();
        $this->put(route('admin.clientes.avanzar', $p), ['estado' => 'preparando'])->assertRedirect();
        $this->put(route('admin.cocina.avanzar', $item), ['estado_actual' => 'pendiente'])->assertRedirect();
        $this->put(route('admin.cocina.avanzar', $item), ['estado_actual' => 'en_preparacion'])->assertRedirect();
        $this->put(route('admin.clientes.avanzar', $p), ['estado' => 'listo'])->assertRedirect();
        $this->put(route('admin.clientes.avanzar', $p), ['estado' => 'en_ruta', 'repartidor' => 'Repartidor QA'])->assertRedirect();
        $this->put(route('admin.clientes.avanzar', $p), ['estado' => 'entregado'])->assertStatus(422);
        $this->put(route('admin.comandas.marcar-servida', $c))->assertRedirect();
        $this->post(route('admin.caja.abrir'), ['fondo' => 0])->assertRedirect();
        $this->post(route('admin.caja.cobrar', $c), ['pagos' => [['metodo' => 'tarjeta', 'importe' => 120]]])->assertRedirect();
        $this->put(route('admin.clientes.avanzar', $p), ['estado' => 'entregado'])->assertRedirect();
        $this->get(route('admin.clientes.index'))->assertOk()->assertSee('Cliente QA');
    }

    public function test_gerencia_separa_propinas_costos_gastos_y_oculta_modulo_a_meseros(): void
    {
        $u = $this->admin();
        $r = $this->receta();
        $c = Comanda::create(['mesa' => 'QA', 'mesero_id' => $u->id, 'tipo' => 'mesa', 'estado' => 'en_cocina']);
        $it = $c->items()->create(['receta_id' => $r->id, 'cantidad' => 1, 'precio_unitario' => 100, 'estado' => 'en_preparacion', 'enviada_at' => now()]);
        $this->put(route('admin.cocina.avanzar', $it), ['estado_actual' => 'en_preparacion'])->assertRedirect();
        $this->put(route('admin.comandas.marcar-servida', $c))->assertRedirect();
        $this->post(route('admin.caja.abrir'), ['fondo' => 0]);
        $this->post(route('admin.caja.cobrar', $c), ['propina' => 10, 'pagos' => [['metodo' => 'tarjeta', 'importe' => 110]]])->assertRedirect();
        $this->post(route('admin.finanzas.gasto'), ['fecha' => Ajuste::hoy(), 'categoria' => 'Servicios', 'importe' => 5, 'descripcion' => 'Gasto de prueba', 'referencia' => 'G-QA']);
        $this->get(route('admin.gerencia.index'))->assertOk()->assertViewHas('resumen', fn ($x) => $x['Ventas cobradas sin propina'] === 100.0 && $x['Costo de platillos vendidos'] === 20.0 && $x['Resultado operativo estimado'] === 75.0);
        $this->get(route('admin.gerencia.csv'))->assertOk()->assertDownload('gerencia.csv');
        $this->actingAs(User::factory()->create(['role' => 'mesero', 'status' => 'activo']))->get(route('admin.gerencia.index'))->assertForbidden();
    }

    public function test_pantallas_operativas_nuevas_renderizan_y_roles_respetan_areas(): void
    {
        $this->admin();
        foreach (['admin.puesta-marcha', 'admin.dashboard', 'admin.salon.index', 'admin.menu.index', 'admin.compras.index', 'admin.existencias.index', 'admin.finanzas.index', 'admin.personal.index', 'admin.mantenimiento.index', 'admin.clientes.index', 'admin.gerencia.index'] as $ruta) {
            $this->get(route($ruta))->assertOk();
        }
        $this->actingAs(User::factory()->create(['role' => 'almacen', 'status' => 'activo']))->get(route('admin.finanzas.index'))->assertForbidden();
        $this->get(route('admin.compras.index'))->assertOk();
        $this->get(route('admin.clientes.index'))->assertForbidden();
    }

    public function test_cocina_no_prepara_borradores_y_auditoria_no_copia_formularios(): void
    {
        $u = $this->admin();
        $r = $this->receta();
        $c = Comanda::create(['mesa' => 'QA', 'mesero_id' => $u->id, 'tipo' => 'mesa', 'estado' => 'en_cocina']);
        $it = $c->items()->create(['receta_id' => $r->id, 'cantidad' => 1, 'precio_unitario' => 100]);
        $this->put(route('admin.cocina.avanzar', $it), ['estado_actual' => 'pendiente'])->assertStatus(422);
        $this->assertSame('pendiente', $it->fresh()->estado);
        $this->post(route('admin.clientes.guardar'), ['nombre' => 'Cliente de prueba', 'email' => 'privado-qa@example.test', 'consentimiento_contacto' => 0])->assertRedirect();
        $evento = EventoOperacion::where('accion', 'area:admin.clientes.guardar')->firstOrFail();
        $this->assertStringNotContainsString('privado-qa', $evento->detalle);
    }

    public function test_reparto_propinas_no_supera_saldo_y_descontabiliza_efectivo(): void
    {
        $u = $this->admin();
        $r = $this->receta();
        $c = Comanda::create(['mesa' => 'QA', 'mesero_id' => $u->id, 'tipo' => 'mesa', 'estado' => 'servida']);
        $c->items()->create(['receta_id' => $r->id, 'cantidad' => 1, 'precio_unitario' => 100, 'estado' => 'servido']);
        $this->post(route('admin.caja.abrir'), ['fondo' => 0]);
        $origen = Caja::firstOrFail();
        $this->post(route('admin.caja.cobrar', $c), ['propina' => 10, 'pagos' => [['metodo' => 'tarjeta', 'importe' => 110]]])->assertRedirect();
        $this->put(route('admin.caja.cerrar', $origen), ['efectivo_contado' => 0])->assertRedirect();
        $this->post(route('admin.caja.abrir'), ['fondo' => 20]);
        $actual = Caja::whereNull('cerrada_at')->firstOrFail();
        $this->post(route('admin.personal.propina'), ['caja_origen_id' => $origen->id, 'user_id' => $u->id, 'importe' => 10, 'referencia' => 'PROP-QA-1'])->assertRedirect();
        $this->assertEquals(10, app(CajaService::class)->esperado($actual));
        $this->post(route('admin.personal.propina'), ['caja_origen_id' => $origen->id, 'user_id' => $u->id, 'importe' => 1, 'referencia' => 'PROP-QA-2'])->assertStatus(422);
        $this->get(route('admin.personal.index'))->assertOk();
    }

    public function test_dividir_y_unir_conservan_descuentos_extras_y_cantidades_de_formulario(): void
    {
        $u = $this->admin();
        $r = $this->receta();
        $extra = Receta::create(['Nombre' => 'Extra QA', 'es_extra' => true, 'precio_platillo' => 20]);
        $c = Comanda::create(['mesa' => 'QA', 'mesero_id' => $u->id, 'tipo' => 'mesa', 'descuento' => 22]);
        $a = $c->items()->create(['receta_id' => $r->id, 'cantidad' => 1, 'precio_unitario' => 120, 'extra_receta_id' => $extra->id, 'extra_nombre' => 'Extra QA', 'estacion' => 'barra']);
        $c->items()->create(['receta_id' => $r->id, 'cantidad' => 1, 'precio_unitario' => 100]);
        $this->post(route('admin.comandas.dividir', $c), ['item_id' => (string) $a->id, 'cantidad' => '1'])->assertRedirect();
        $n = Comanda::where('id', '!=', $c->id)->firstOrFail();
        $this->assertEquals(198, $c->fresh()->total + $n->total);
        $this->assertDatabaseMissing('comanda_items', ['comanda_id' => $c->id, 'cantidad' => 0]);
        $this->assertEquals($extra->id, $n->items()->first()->extra_receta_id);
        $this->post(route('admin.comandas.unir', $n), ['destino_id' => $c->id])->assertRedirect();
        $this->assertEquals(198, $c->fresh()->total);
    }
}
