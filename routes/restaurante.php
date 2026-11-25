<?php

use App\Http\Controllers\Admin\ClienteController;
use App\Http\Controllers\Admin\ComandaController;
use App\Http\Controllers\Admin\CompraController;
use App\Http\Controllers\Admin\ExistenciaController;
use App\Http\Controllers\Admin\FinanzaController;
use App\Http\Controllers\Admin\GerenciaController;
use App\Http\Controllers\Admin\MantenimientoController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\PersonalController;
use App\Http\Controllers\Admin\PuestaMarchaController;
use App\Http\Controllers\Admin\SalonController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'audit.area', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('puesta-marcha', [PuestaMarchaController::class, 'index'])->name('puesta-marcha');
    Route::put('puesta-marcha/recetas/{receta}', [PuestaMarchaController::class, 'precio'])->name('puesta-marcha.precio');
});
Route::middleware(['auth', 'audit.area', 'role:mesero,capitan,cajero'])->prefix('admin/salon')->name('admin.salon.')->controller(SalonController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('zonas', 'zona')->name('zona');
    Route::put('mesas/{mesa}', 'mesa')->name('mesa');
    Route::put('mesas/{mesa}/limpiar', 'limpiar')->name('limpiar');
    Route::post('reservas', 'reserva')->name('reserva');
    Route::put('reservas/{reserva}', 'reservaEstado')->name('reserva-estado');
    Route::post('espera', 'espera')->name('espera');
    Route::put('espera/{espera}', 'atender')->name('atender');
    Route::put('mover/{comanda}', 'mover')->name('mover');
});
Route::middleware(['auth', 'audit.area', 'role:mesero,capitan,cajero'])->prefix('admin/comandas/{comanda}/items/{item}')->name('admin.comandas.')->group(function () {
    Route::put('servir', [ComandaController::class, 'servirItem'])->name('item-servir');
    Route::put('cancelar', [ComandaController::class, 'cancelarItem'])->name('item-cancelar');
});
Route::get('admin/comandas/{comanda}/estado', [ComandaController::class, 'estado'])->middleware(['auth', 'audit.area', 'role:mesero,capitan,cajero,cocinero'])->name('admin.comandas.estado');
Route::middleware(['auth', 'audit.area', 'role:cocinero,capitan'])->prefix('admin/menu')->name('admin.menu.')->controller(MenuController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('fichas', 'fichas')->name('fichas');
    Route::post('/', 'crear')->name('crear');
    Route::put('{receta}', 'actualizar')->name('actualizar');
    Route::post('produccion/registrar', 'producir')->name('producir');
});
Route::middleware(['auth', 'audit.area', 'role:almacen'])->prefix('admin/compras')->name('admin.compras.')->controller(CompraController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'crear')->name('crear');
    Route::put('{orden}/aprobar', 'aprobar')->name('aprobar');
    Route::post('lineas/{linea}/recibir', 'recibir')->name('recibir');
    Route::post('recepciones/{recepcion}/devolver', 'devolver')->name('devolver');
    Route::post('pagos', 'pago')->name('pago');
});
Route::middleware(['auth', 'audit.area', 'role:almacen'])->prefix('admin/existencias')->name('admin.existencias.')->controller(ExistenciaController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('ubicaciones', 'ubicacion')->name('ubicacion');
    Route::post('traslados', 'trasladar')->name('trasladar');
    Route::post('conteos', 'contar')->name('contar');
    Route::put('conteos/{solicitud}/aprobar', 'aprobar')->name('aprobar');
});
Route::middleware(['auth', 'audit.area', 'role:cajero'])->prefix('admin/finanzas')->name('admin.finanzas.')->controller(FinanzaController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('movimientos', 'movimiento')->name('movimiento');
    Route::post('gastos', 'gasto')->name('gasto');
    Route::put('cuentas/{comanda}/descuento', 'descuento')->name('descuento');
    Route::post('cuentas/{comanda}/devolver', 'devolver')->name('devolver');
    Route::post('cuentas/{comanda}/separar', 'separar')->name('separar');
    Route::put('cierres/{caja}/revisar', 'revisar')->name('revisar');
});
Route::middleware(['auth', 'audit.area', 'role:mesero,cocinero,capitan,cajero,almacen'])->prefix('admin/personal')->name('admin.personal.')->controller(PersonalController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('turnos', 'turno')->name('turno');
    Route::put('turnos/{turno}', 'cancelar')->name('cancelar');
    Route::post('asistencia', 'marcar')->name('marcar');
    Route::post('incidencias', 'incidencia')->name('incidencia');
    Route::post('propinas', 'propina')->name('propina');
});
Route::middleware(['auth', 'audit.area', 'role:capitan,cocinero,almacen'])->prefix('admin/mantenimiento')->name('admin.mantenimiento.')->controller(MantenimientoController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('equipos', 'equipo')->name('equipo');
    Route::put('equipos/{equipo}', 'estado')->name('estado');
    Route::post('tareas', 'tarea')->name('tarea');
    Route::post('listas', 'generar')->name('generar');
    Route::put('listas/{registro}/completar', 'completar')->name('completar');
    Route::put('listas/{registro}/verificar', 'verificar')->name('verificar');
    Route::post('temperaturas', 'temperatura')->name('temperatura');
    Route::post('incidencias', 'incidencia')->name('incidencia');
    Route::put('incidencias/{incidencia}', 'resolver')->name('resolver');
});
Route::middleware(['auth', 'audit.area', 'role:mesero,capitan,cajero'])->prefix('admin/clientes')->name('admin.clientes.')->controller(ClienteController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'guardar')->name('guardar');
    Route::put('{cliente}', 'guardar')->whereNumber('cliente')->name('actualizar');
    Route::put('cuentas/{comanda}', 'vincular')->name('vincular');
    Route::post('pedidos', 'pedido')->name('pedido');
    Route::put('pedidos/{pedido}/estado', 'avanzar')->name('avanzar');
});
Route::middleware(['auth', 'audit.area', 'role:admin'])->prefix('admin/gerencia')->name('admin.gerencia.')->controller(GerenciaController::class)->group(function () {
    Route::get('/','index')->name('index');
    Route::get('csv','csv')->name('csv');
});

Route::middleware(['auth', 'audit.area', 'role:mesero,cocinero,capitan,cajero,almacen'])->prefix('admin/mis-tareas')->name('admin.tareas.')->group(function () {
    Route::get('/', [MantenimientoController::class, 'misTareas'])->name('index');
    Route::put('{registro}', [MantenimientoController::class, 'completar'])->name('completar');
});

Route::get('admin/inicio', [\App\Http\Controllers\Admin\InicioController::class, 'index'])->middleware(['auth', 'role:mesero,cocinero,capitan,cajero,almacen'])->name('admin.inicio');
