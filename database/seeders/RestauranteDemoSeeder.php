<?php

namespace Database\Seeders;

use App\Models\Ajuste;
use App\Models\AlmacenProducto;
use App\Models\Caja;
use App\Models\Comanda;
use App\Models\ComandaItem;
use App\Models\EventoOperacion;
use App\Models\Ingrediente;
use App\Models\LoteInventario;
use App\Models\Mesa;
use App\Models\MovimientoInventario;
use App\Models\Proveedor;
use App\Models\Receta;
use App\Models\User;
use App\Services\CajaService;
use App\Services\ConsumoInventario;
use App\Services\ExistenciasArea;
use App\Services\LotesInventario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/** Datos sintéticos locales. No borra tablas ni sustituye datos completos. */
class RestauranteDemoSeeder extends Seeder
{
    public const PASSWORD = 'DemoCocina2026!';

    private array $usuarios = [];

    private array $productos = [];

    private array $recetas = [];

    private array $areas = [];

    private int $proveedor;

    public function run(): void
    {
        $conexion = DB::connection()->getConfig();
        if (! app()->environment(['local', 'testing']) || ! in_array($conexion['host'] ?? '', ['127.0.0.1', 'localhost', '::1'], true)) {
            throw new RuntimeException('Los datos DEMO solo se cargan en un entorno local o de pruebas y una base local.');
        }
        if (Ajuste::valor('demo_activo') === '1') {
            $this->command?->info('Los datos DEMO ya están cargados. No se duplicaron ni reiniciaron operaciones.');

            return;
        }
        $anterior = Auth::user();
        try {
            DB::transaction(function () {
                $this->usuarios();
                Auth::onceUsingId($this->usuarios['admin']->id);
                $this->proveedor = Proveedor::firstOrCreate(['nombre' => '[DEMO] Abastos del restaurante'], ['telefono' => '0000000000', 'email' => 'proveedor@example.test', 'direccion' => 'Dirección ficticia de prueba'])->id;
                $this->catalogo();
                $this->completarRecetasAnteriores();
                $this->stockInicial();
                $this->produccion();
                $this->areasYTraslados();
                $this->salonYClientes();
                $this->compras();
                $this->cajaYVentaAnterior();
                $this->personalYMantenimiento();
                Ajuste::updateOrCreate(['clave' => 'demo_activo'], ['valor' => '1']);
                Ajuste::updateOrCreate(['clave' => 'demo_fecha'], ['valor' => now()->toIso8601String()]);
                EventoOperacion::create(['user_id' => $this->usuarios['admin']->id, 'accion' => 'demo_preparado', 'detalle' => 'Datos sintéticos de prueba. Precios y cantidades pendientes completados con supuestos DEMO.']);
            });
        } finally {
            if ($anterior) {
                Auth::setUser($anterior);
            } else {
                Auth::forgetUser();
            }
        }
        $this->command?->info('Datos DEMO cargados. Ninguna tabla se borró y los valores completos anteriores se conservaron.');
    }

    private function fila(string $tabla, array $clave, array $datos): int
    {
        $existe = DB::table($tabla)->where($clave)->value('id');

        return $existe ?: DB::table($tabla)->insertGetId($clave + $datos);
    }

    private function usuarios(): void
    {
        $nombres = ['admin' => 'Admin', 'sistemas' => 'Sistemas', 'mesero' => 'Mesero', 'cocinero' => 'Cocina', 'capitan' => 'Capitan', 'cajero' => 'Cajero', 'almacen' => 'Almacen'];
        foreach ($nombres as $rol => $nombre) {
            $codigo = 990100 + count($this->usuarios);
            while (User::withTrashed()->where('codigo_empleado', (string) $codigo)->exists()) {
                $codigo++;
            }
            $this->usuarios[$rol] = User::firstOrCreate(['email' => 'demo-'.$rol.'@example.test'], ['name' => 'DEMO '.$nombre, 'role' => $rol, 'status' => 'activo', 'codigo_empleado' => (string) $codigo, 'password' => Hash::make(self::PASSWORD)]);
            if (! $this->usuarios[$rol]->isActive() || $this->usuarios[$rol]->role !== $rol) {
                throw new RuntimeException('Existe un usuario DEMO modificado. Revísalo antes de cargar la demostración.');
            }
        }
    }

    private function producto(string $clave, string $nombre, string $unidad, float $precio, string $sub = 'proteina_fresca', string $categoria = 'ingrediente'): AlmacenProducto
    {
        return $this->productos[$clave] = AlmacenProducto::firstOrCreate(['nombre' => '[DEMO] '.$nombre], ['unidad' => $unidad, 'categoria' => $categoria, 'subcategoria' => $sub, 'precio_unitario' => $precio, 'stock' => 0, 'stock_minimo' => 5]);
    }

    private function receta(string $clave, string $nombre, string $estacion, float $precio, array $composicion, int $porciones = 1, bool $vendible = true, bool $extra = false): Receta
    {
        $r = Receta::firstOrCreate(['Nombre' => '[DEMO] '.$nombre], ['TipoC' => $estacion === 'postres' ? 'Postre' : 'Comida', 'Procedimiento' => 'Preparación ficticia DEMO para probar el sistema.', 'estacion' => $estacion, 'porciones' => $porciones, 'precio_platillo' => $precio, 'vendible' => $vendible, 'es_extra' => $extra, 'categoria_menu' => 'DEMO']);
        foreach ($composicion as $producto => $cantidad) {
            $p = $this->productos[$producto];
            $i = Ingrediente::firstOrCreate(['almacen_producto_id' => $p->id], ['Nombre' => $p->nombre]);
            $r->ingredientes()->syncWithoutDetaching([$i->id => ['cantidad_num' => $cantidad, 'unidad' => $p->unidad, 'cantidad' => 'DEMO '.$cantidad.' '.$p->unidad]]);
        }

        return $this->recetas[$clave] = $r;
    }

    private function catalogo(): void
    {
        $this->producto('pollo', 'Pechuga de pollo', 'kg', 100);
        $this->producto('arroz', 'Arroz', 'kg', 30, 'grano_cereal', 'abarrote');
        $this->producto('agua', 'Agua para preparación', 'L', 20, 'agua', 'bebida');
        $this->producto('azucar', 'Azúcar', 'kg', 30, 'dulce', 'abarrote');
        $this->producto('limon', 'Limón', 'kg', 40, 'fruta');
        $this->producto('verdura', 'Verduras para ensalada', 'kg', 30, 'verdura');
        $this->producto('leche', 'Leche', 'L', 25, 'lacteo_fresco');
        $this->producto('huevo', 'Huevo', 'pieza', 3);
        $this->producto('queso', 'Queso', 'kg', 150, 'lacteo_fresco');
        $this->producto('preparado', 'Arroz preparado', 'kg', 35);
        $this->receta('pollo', 'Pollo con arroz', 'caliente', 150, ['pollo' => .2, 'arroz' => .1]);
        $this->receta('limonada', 'Limonada', 'barra', 40, ['agua' => .3, 'azucar' => .02, 'limon' => .04]);
        $this->receta('ensalada', 'Ensalada', 'fria', 90, ['verdura' => .15]);
        $this->receta('flan', 'Flan', 'postres', 60, ['leche' => .15, 'huevo' => 1, 'azucar' => .02]);
        $this->recetas['flan']->update(['alergenos' => 'DEMO: leche y huevo']);
        $this->receta('extra', 'Extra de queso', 'caliente', 20, ['queso' => .03], 1, false, true);
        $this->recetas['extra']->update(['alergenos' => 'DEMO: leche']);
        $this->receta('base', 'Base de arroz', 'caliente', 10, ['arroz' => 1, 'agua' => 2], 10, false);
        $this->receta('combo', 'Menú completo', 'caliente', 220, ['pollo' => .2, 'arroz' => .1, 'agua' => .3, 'azucar' => .04, 'limon' => .04, 'leche' => .15, 'huevo' => 1]);
        foreach (['pollo', 'limonada', 'flan'] as $base) {
            $this->fila('receta_componentes', ['receta_id' => $this->recetas['combo']->id, 'base_id' => $this->recetas[$base]->id], ['porciones' => 1]);
        }
        $this->recetas['combo']->update(['alergenos' => 'DEMO: leche y huevo']);
    }

    private function completarRecetasAnteriores(): void
    {
        foreach (Receta::with('ingredientes.almacenProducto')->get() as $r) {
            if ($r->precio_platillo === null) {
                $r->precio_platillo = match ($r->TipoC) {
                    'Postre' => 60,'Desayuno' => 95,'Cena' => 120,default => 150
                };
            }
            if (! $r->porciones || $r->porciones < 1) {
                $r->porciones = 1;
            }
            if (! str_starts_with($r->Nombre, '[DEMO]')) {
                $r->categoria_menu = $r->categoria_menu ?: 'DEMO: valores de puesta en marcha';
            }
            $r->save();
            if ($r->ingredientes->isEmpty()) {
                $p = $this->productos['arroz'];
                $i = Ingrediente::where('almacen_producto_id', $p->id)->firstOrFail();
                $r->ingredientes()->attach($i->id, ['cantidad_num' => .1, 'unidad' => 'kg', 'cantidad' => 'DEMO 0.1 kg']);
            }
            foreach ($r->ingredientes as $i) {
                $p = $i->almacenProducto;
                if (! $p) {
                    $p = AlmacenProducto::firstOrCreate(['nombre' => mb_substr('[DEMO] Ingrediente '.$i->id.' '.$i->Nombre, 0, 200)], ['categoria' => 'ingrediente', 'subcategoria' => 'especia', 'unidad' => 'g', 'precio_unitario' => .1, 'stock' => 0, 'stock_minimo' => 100]);
                    $i->update(['almacen_producto_id' => $p->id]);
                }
                $cantidad = $i->pivot->cantidad_num;
                if (! $cantidad || $cantidad <= 0 || ! Receta::factorConversion($i->pivot->unidad, $p->unidad)) {
                    // Se usan supuestos explícitos de prueba; no se interpretan tazas/cucharadas como medidas reales.
                    $cantidad = match ($p->unidad) {
                        'kg' => .05,'g' => 10,'L' => .1,'ml' => 50,default => 1
                    };
                    $r->ingredientes()->updateExistingPivot($i->id, ['cantidad_num' => $cantidad, 'unidad' => $p->unidad, 'cantidad' => mb_substr('DEMO '.$cantidad.' '.$p->unidad.'; original: '.$i->pivot->cantidad, 0, 100)]);
                }
            }
        }
    }

    private function entrada(AlmacenProducto $p, float $cantidad, float $precio, string $lote, ?string $caducidad = null, ?int $proveedor = null, string $motivo = 'Carga inicial DEMO'): LoteInventario
    {
        $p->refresh();
        $m = MovimientoInventario::create(['almacen_producto_id' => $p->id, 'user_id' => $this->usuarios['admin']->id, 'tipo' => 'entrada', 'cantidad' => $cantidad, 'stock_resultante' => $p->stock + $cantidad, 'costo_unitario' => $precio, 'precio_anterior' => $p->precio_unitario, 'proveedor_id' => $proveedor, 'motivo' => $motivo]);
        $p->update(['stock' => $p->stock + $cantidad, 'precio_unitario' => $precio]);
        $l = LoteInventario::create(['almacen_producto_id' => $p->id, 'codigo' => $lote, 'disponible' => $cantidad, 'caducidad' => $caducidad]);
        DB::table('movimiento_lotes')->insert(['movimiento_id' => $m->id, 'lote_id' => $l->id, 'cantidad' => $cantidad]);

        return $l;
    }

    private function stockInicial(): void
    {
        foreach (AlmacenProducto::orderBy('id')->get() as $p) {
            if ($p->id === $this->productos['preparado']->id) {
                continue;
            }
            $precio = $p->precio_unitario ?? match ($p->unidad) {
                'kg' => 80,'g' => .1,'L' => 25,'ml' => .03,default => 10
            };
            $objetivo = match ($p->unidad) {
                'kg','L' => 100,'g','ml' => 100000,default => 500
            };
            if ($p->stock_minimo <= 0) {
                $p->update(['stock_minimo' => in_array($p->unidad, ['g', 'ml']) ? 100 : 5]);
            }
            if ($p->stock < $objetivo) {
                $this->entrada($p, round($objetivo - $p->stock, 6), (float) $precio, 'DEMO-INICIAL-'.$p->id, Carbon::parse(Ajuste::hoy())->addDays(90)->toDateString(), $this->proveedor);
            } elseif ($p->precio_unitario === null) {
                $p->update(['precio_unitario' => $precio]);
            }
        }
    }

    private function produccion(): void
    {
        $p = $this->productos['preparado'];
        $id = $this->fila('producciones', ['lote' => 'DEMO-PRODUCCION-001'], ['receta_id' => $this->recetas['base']->id, 'almacen_producto_id' => $p->id, 'user_id' => $this->usuarios['cocinero']->id, 'porciones' => 2, 'cantidad_real' => .4, 'caducidad' => Carbon::parse(Ajuste::hoy())->addDays(7)->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
        $item = new ComandaItem;
        $item->receta_id = $this->recetas['base']->id;
        $item->cantidad = 2;
        $item->produccion_id = $id;
        app(ConsumoInventario::class)->descontar($item);
        $costo = MovimientoInventario::where('produccion_id', $id)->get()->sum(fn ($m) => abs($m->cantidad) * $m->costo_unitario);
        $l = $this->entrada($p, .4, round($costo / .4, 2), 'DEMO-PRODUCCION-001', Carbon::parse(Ajuste::hoy())->addDays(7)->toDateString(), null, 'Producción DEMO de base de arroz');
        MovimientoInventario::where('almacen_producto_id', $p->id)->where('tipo', 'entrada')->update(['tipo' => 'produccion', 'produccion_id' => $id]);
    }

    private function areasYTraslados(): void
    {
        foreach (['caliente' => 'Cocina caliente', 'fria' => 'Cocina fría', 'barra' => 'Barra', 'postres' => 'Postres'] as $estacion => $nombre) {
            $this->areas[$estacion] = $this->fila('ubicaciones', ['estacion' => $estacion], ['nombre' => '[DEMO] '.$nombre, 'created_at' => now(), 'updated_at' => now()]);
        }
        foreach (AlmacenProducto::orderBy('id')->get() as $p) {
            $p->refresh();
            $central = app(ExistenciasArea::class)->saldo($p, null);
            $cantidad = round($central * .15, 6);
            if ($cantidad <= 0) {
                continue;
            }
            foreach ($this->areas as $area) {
                $id = $this->fila('traslados_inventario', ['producto_id' => $p->id, 'destino_id' => $area, 'motivo' => 'Carga de área DEMO'], ['origen_id' => null, 'cantidad' => $cantidad, 'user_id' => $this->usuarios['almacen']->id, 'created_at' => now(), 'updated_at' => now()]);
                app(ExistenciasArea::class)->trasladar($p, null, $area, $cantidad, $id);
            }
        }
        $p = $this->productos['arroz']->fresh();
        $cantidad = app(ExistenciasArea::class)->saldo($p, $this->areas['caliente']);
        $this->fila('conteos_inventario', ['producto_id' => $p->id, 'motivo' => 'Conteo inicial DEMO sin diferencia'], ['ubicacion_id' => $this->areas['caliente'], 'teorico' => $cantidad, 'real' => $cantidad, 'user_id' => $this->usuarios['almacen']->id, 'created_at' => now(), 'updated_at' => now()]);
        // Ejemplos de alertas separados de los ingredientes del menú.
        $v = $this->producto('vencido', 'Producto vencido para practicar merma', 'kg', 10);
        $this->entrada($v, 5, 10, 'DEMO-VENCIDO', Carbon::parse(Ajuste::hoy())->subDay()->toDateString(), $this->proveedor, 'Lote vencido ficticio DEMO, no usar en recetas');
        $b = $this->producto('bajo', 'Servilletas con stock bajo', 'paquete', 15, 'papel', 'insumo');
        $b->update(['stock_minimo' => 20]);
        $this->entrada($b, 2, 15, 'DEMO-BAJO', null, $this->proveedor);
    }

    private function salonYClientes(): void
    {
        $salon = $this->fila('zonas', ['nombre' => '[DEMO] Salón'], ['created_at' => now(), 'updated_at' => now()]);
        $terraza = $this->fila('zonas', ['nombre' => '[DEMO] Terraza'], ['created_at' => now(), 'updated_at' => now()]);
        foreach (['S1', 'S2', 'S3', 'T1', 'T2', 'T3'] as $n => $nombre) {
            Mesa::firstOrCreate(['nombre' => 'DEMO '.$nombre], ['capacidad' => $nombre === 'T3' ? 2 : 4, 'activa' => true, 'zona_id' => str_starts_with($nombre, 'S') ? $salon : $terraza, 'pos_x' => $n % 3 + 1, 'pos_y' => 1, 'servicio' => 'disponible']);
        }
        $cliente = $this->fila('clientes', ['email' => 'cliente-demo@example.test'], ['nombre' => '[DEMO] Cliente de salón', 'telefono' => '0000000001', 'consentimiento_contacto' => false, 'created_at' => now(), 'updated_at' => now()]);
        $reparto = $this->fila('clientes', ['email' => 'reparto-demo@example.test'], ['nombre' => '[DEMO] Cliente de reparto', 'telefono' => '0000000002', 'consentimiento_contacto' => false, 'created_at' => now(), 'updated_at' => now()]);
        $mesa = Mesa::where('nombre', 'DEMO S3')->firstOrFail();
        $this->fila('reservas', ['nombre' => '[DEMO] Reserva de prueba', 'mesa_id' => $mesa->id], ['cliente_id' => $cliente, 'telefono' => '0000000001', 'personas' => 3, 'inicio' => now()->addHours(2), 'fin' => now()->addHours(3), 'estado' => 'confirmada', 'created_at' => now(), 'updated_at' => now()]);
        $this->fila('lista_espera', ['nombre' => '[DEMO] Grupo en espera'], ['personas' => 2, 'estado' => 'esperando', 'created_at' => now(), 'updated_at' => now()]);
        $c = Comanda::firstOrCreate(['mesa' => '[DEMO] Pedido para reparto'], ['tipo' => 'llevar', 'mesero_id' => $this->usuarios['mesero']->id, 'cliente_id' => $reparto, 'comensales' => 2, 'cargo_envio' => 20, 'notas' => 'DEMO: pedido abierto para practicar preparación y entrega.']);
        $c->items()->firstOrCreate(['receta_id' => $this->recetas['limonada']->id], ['cantidad' => 2, 'precio_unitario' => 40, 'estacion' => 'barra', 'comensal' => 1, 'notas' => 'DEMO: sin hielo']);
        $this->fila('pedidos_externos', ['referencia' => 'DEMO-EXT-001'], ['comanda_id' => $c->id, 'cliente_id' => $reparto, 'canal' => 'reparto', 'estado' => 'confirmado', 'direccion' => 'Dirección ficticia DEMO, sin envío real', 'prometido_para' => now()->addHours(1), 'created_at' => now(), 'updated_at' => now()]);
    }

    private function compras(): void
    {
        $pendiente = $this->fila('ordenes_compra', ['motivo' => '[DEMO] Solicitud pendiente de aprobar'], ['proveedor_id' => $this->proveedor, 'user_id' => $this->usuarios['almacen']->id, 'estado' => 'solicitada', 'created_at' => now(), 'updated_at' => now()]);
        $this->fila('compra_lineas', ['orden_id' => $pendiente, 'producto_id' => $this->productos['arroz']->id], ['cantidad' => 10, 'precio' => 28]);
        $parcial = $this->fila('ordenes_compra', ['motivo' => '[DEMO] Compra parcialmente recibida'], ['proveedor_id' => $this->proveedor, 'user_id' => $this->usuarios['almacen']->id, 'estado' => 'parcial', 'created_at' => now(), 'updated_at' => now()]);
        $linea = $this->fila('compra_lineas', ['orden_id' => $parcial, 'producto_id' => $this->productos['pollo']->id], ['cantidad' => 10, 'recibida' => 3, 'precio' => 100]);
        $l = $this->entrada($this->productos['pollo'], 3, 100, 'DEMO-COMPRA-001', Carbon::parse(Ajuste::hoy())->addDays(30)->toDateString(), $this->proveedor, 'Recepción de compra DEMO-REC-001');
        $this->fila('compra_recepciones', ['referencia' => 'DEMO-REC-001'], ['linea_id' => $linea, 'user_id' => $this->usuarios['almacen']->id, 'factura' => 'DEMO-FACTURA-001', 'lote_id' => $l->id, 'cantidad' => 3, 'created_at' => now(), 'updated_at' => now()]);
        $this->fila('proveedor_pagos', ['referencia' => 'DEMO-PAGO-001'], ['proveedor_id' => $this->proveedor, 'user_id' => $this->usuarios['admin']->id, 'importe' => 100, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function cajaYVentaAnterior(): void
    {
        $cliente = DB::table('clientes')->where('email', 'cliente-demo@example.test')->value('id');
        $c = Comanda::create(['mesa' => '[DEMO] Venta histórica de ejemplo', 'tipo' => 'llevar', 'mesero_id' => $this->usuarios['mesero']->id, 'cliente_id' => $cliente, 'estado' => 'servida', 'notas' => 'Venta ficticia DEMO para consultar reportes y ticket.']);
        $i = $c->items()->create(['receta_id' => $this->recetas['pollo']->id, 'cantidad' => 1, 'precio_unitario' => 150, 'estado' => 'servido', 'estacion' => 'caliente', 'enviada_at' => now()->subMinutes(45)]);
        $i->iniciado_at = now()->subMinutes(40);
        $i->listo_at = now()->subMinutes(30);
        app(ConsumoInventario::class)->descontar($i);
        $i->save();
        Auth::onceUsingId($this->usuarios['cajero']->id);
        $caja = Caja::create(['user_id' => $this->usuarios['cajero']->id, 'fondo' => 500]);
        app(CajaService::class)->cobrar($c, [['metodo' => 'efectivo', 'importe' => 165, 'recibido' => 200]], 15);
        $gasto = $this->fila('movimientos_caja', ['referencia' => 'DEMO-GASTO-001'], ['caja_id' => $caja->id, 'user_id' => $this->usuarios['cajero']->id, 'tipo' => 'gasto', 'importe' => 20, 'motivo' => '[DEMO] Material de limpieza', 'created_at' => now(), 'updated_at' => now()]);
        $this->fila('gastos_restaurante', ['referencia' => 'DEMO-GASTO-001'], ['movimiento_id' => $gasto, 'user_id' => $this->usuarios['cajero']->id, 'fecha' => Ajuste::hoy(), 'categoria' => 'DEMO Limpieza', 'importe' => 20, 'descripcion' => '[DEMO] Material de limpieza', 'created_at' => now(), 'updated_at' => now()]);
        $esperado = app(CajaService::class)->esperado($caja);
        $caja->update(['efectivo_esperado' => $esperado, 'efectivo_contado' => $esperado, 'diferencia' => 0, 'cerrada_at' => now(), 'revision' => '[DEMO] Cierre conciliado', 'revisada_por' => $this->usuarios['admin']->id]);
        Auth::onceUsingId($this->usuarios['admin']->id);
        $actual = Caja::create(['user_id' => $this->usuarios['admin']->id, 'fondo' => 200]);
        $mov = $this->fila('movimientos_caja', ['referencia' => 'DEMO-PROPINA-001'], ['caja_id' => $actual->id, 'user_id' => $this->usuarios['admin']->id, 'tipo' => 'propina', 'importe' => 5, 'motivo' => '[DEMO] Entrega parcial de propina', 'created_at' => now(), 'updated_at' => now()]);
        $this->fila('repartos_propinas', ['movimiento_id' => $mov], ['caja_origen_id' => $caja->id, 'user_id' => $this->usuarios['mesero']->id, 'importe' => 5, 'created_at' => now(), 'updated_at' => now()]);
        // Una merma pequeña y un conteo sin diferencias permiten explorar inventario y gerencia.
        $p = $this->productos['verdura']->fresh();
        $m = MovimientoInventario::create(['almacen_producto_id' => $p->id, 'ubicacion_id' => $this->areas['fria'], 'user_id' => $this->usuarios['almacen']->id, 'tipo' => 'merma', 'cantidad' => -.01, 'stock_resultante' => $p->stock - .01, 'costo_unitario' => $p->precio_unitario, 'motivo' => '[DEMO] Merma de preparación']);
        app(LotesInventario::class)->retirar($p, .01, $m, true);
        $p->update(['stock' => $p->stock - .01]);
    }

    private function personalYMantenimiento(): void
    {
        $zona = Ajuste::valor('zona_horaria', 'America/Tijuana');
        $dia = now($zona)->toDateString();
        foreach (['mesero' => 'Salón', 'cocinero' => 'Cocina', 'capitan' => 'Recepción', 'cajero' => 'Caja', 'almacen' => 'Almacén'] as $rol => $area) {
            $this->fila('turnos_personal', ['user_id' => $this->usuarios[$rol]->id, 'area' => '[DEMO] '.$area], ['inicio' => Carbon::parse($dia.' 08:00', $zona)->utc(), 'fin' => Carbon::parse($dia.' 16:00', $zona)->utc(), 'estado' => 'asignado', 'created_at' => now(), 'updated_at' => now()]);
        }
        $this->fila('asistencias', ['user_id' => $this->usuarios['cocinero']->id, 'entrada' => now()->subMinutes(30)->startOfMinute()], ['created_at' => now(), 'updated_at' => now()]);
        $this->fila('incidencias_personal', ['user_id' => $this->usuarios['almacen']->id, 'detalle' => '[DEMO] Permiso de ejemplo para mañana'], ['registrada_por' => $this->usuarios['admin']->id, 'fecha' => Carbon::parse($dia)->addDay()->toDateString(), 'tipo' => 'permiso', 'created_at' => now(), 'updated_at' => now()]);
        $frio = $this->fila('equipos', ['nombre' => '[DEMO] Refrigerador de cocina'], ['area' => 'Cocina', 'estado' => 'operativo', 'temperatura_min' => 1, 'temperatura_max' => 5, 'nota_estado' => 'Rangos ficticios de demostración', 'created_at' => now(), 'updated_at' => now()]);
        $horno = $this->fila('equipos', ['nombre' => '[DEMO] Horno'], ['area' => 'Cocina caliente', 'estado' => 'mantenimiento', 'nota_estado' => 'Mantenimiento ficticio programado', 'created_at' => now(), 'updated_at' => now()]);
        foreach ([3, 9] as $temperatura) {
            $this->fila('lecturas_temperatura', ['equipo_id' => $frio, 'temperatura' => $temperatura], ['user_id' => $this->usuarios['cocinero']->id, 'fuera_rango' => $temperatura > 5, 'created_at' => now(), 'updated_at' => now()]);
        }
        $this->fila('incidencias_mantenimiento', ['equipo_id' => $frio, 'detalle' => '[DEMO] Lectura fuera de rango: 9 °C'], ['user_id' => $this->usuarios['cocinero']->id, 'prioridad' => 'alta', 'estado' => 'abierta', 'created_at' => now(), 'updated_at' => now()]);
        $this->fila('incidencias_mantenimiento', ['equipo_id' => $horno, 'detalle' => '[DEMO] Revisar equipo antes del siguiente turno'], ['user_id' => $this->usuarios['capitan']->id, 'prioridad' => 'media', 'estado' => 'en_proceso', 'programada_para' => Carbon::parse($dia)->addDay()->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
        $tareas = [['Apertura de salón', 'apertura', 'Salón', 'capitan', 'verificada'], ['Limpieza de superficies', 'limpieza', 'Cocina', 'cocinero', 'pendiente'], ['Revisión de almacén', 'limpieza', 'Almacén', 'almacen', 'realizada'], ['Cierre de caja', 'cierre', 'Caja', 'cajero', 'pendiente']];
        foreach ($tareas as [$nombre,$tipo,$area,$rol,$estado]) {
            $id = $this->fila('tareas_operacion',['nombre' => '[DEMO] '.$nombre],['tipo' => $tipo, 'area' => $area, 'responsable_id' => $this->usuarios[$rol]->id, 'frecuencia' => 'diaria', 'dia_semana' => 1, 'created_at' => now(), 'updated_at' => now()]);
            $this->fila('tarea_registros',['tarea_id' => $id, 'fecha' => $dia],['estado' => $estado, 'realizada_por' => $estado === 'pendiente' ? null : $this->usuarios[$rol]->id, 'verificada_por' => $estado === 'verificada' ? $this->usuarios['admin']->id : null, 'observaciones' => $estado === 'pendiente' ? null : '[DEMO] Registro ficticio de tarea realizada', 'created_at' => now(), 'updated_at' => now()]);
        }
        foreach (['nombre_restaurante' => '[DEMO] CocinaLab restaurante de pruebas', 'direccion' => 'Dirección ficticia de demostración', 'telefono' => '0000000000', 'mensaje_ticket' => 'Ticket DEMO sin valor comercial', 'moneda' => 'MXN', 'zona_horaria' => 'America/Tijuana'] as $clave => $valor) {
            Ajuste::firstOrCreate(['clave' => $clave],['valor' => $valor]);
        }
    }
}
