<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\PuestaMarchaController;
Route::middleware(['auth','role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('puesta-marcha',[PuestaMarchaController::class,'index'])->name('puesta-marcha');
    Route::put('puesta-marcha/recetas/{receta}',[PuestaMarchaController::class,'precio'])->name('puesta-marcha.precio');
});
Route::middleware(['auth','role:mesero,capitan'])->prefix('admin/salon')->name('admin.salon.')->controller(\App\Http\Controllers\Admin\SalonController::class)->group(function(){
 Route::get('/','index')->name('index');Route::post('zonas','zona')->name('zona');Route::put('mesas/{mesa}','mesa')->name('mesa');Route::post('reservas','reserva')->name('reserva');Route::put('reservas/{reserva}','reservaEstado')->name('reserva-estado');Route::post('espera','espera')->name('espera');Route::put('espera/{espera}','atender')->name('atender');Route::put('mover/{comanda}','mover')->name('mover');
});
Route::middleware(['auth','role:mesero,capitan'])->prefix('admin/comandas/{comanda}/items/{item}')->name('admin.comandas.')->group(function(){
 Route::put('servir',[\App\Http\Controllers\Admin\ComandaController::class,'servirItem'])->name('item-servir');
 Route::put('cancelar',[\App\Http\Controllers\Admin\ComandaController::class,'cancelarItem'])->name('item-cancelar');
});
Route::get('admin/comandas/{comanda}/estado',[\App\Http\Controllers\Admin\ComandaController::class,'estado'])->middleware(['auth','role:mesero,capitan,cajero,cocinero'])->name('admin.comandas.estado');
Route::middleware(['auth','role:cocinero,capitan'])->prefix('admin/menu')->name('admin.menu.')->controller(\App\Http\Controllers\Admin\MenuController::class)->group(function(){Route::get('/','index')->name('index');Route::post('/','crear')->name('crear');Route::put('{receta}','actualizar')->name('actualizar');Route::post('produccion/registrar','producir')->name('producir');});
Route::middleware(['auth','role:almacen'])->prefix('admin/compras')->name('admin.compras.')->controller(\App\Http\Controllers\Admin\CompraController::class)->group(function(){Route::get('/','index')->name('index');Route::post('/','crear')->name('crear');Route::put('{orden}/aprobar','aprobar')->name('aprobar');Route::post('lineas/{linea}/recibir','recibir')->name('recibir');Route::post('recepciones/{recepcion}/devolver','devolver')->name('devolver');Route::post('pagos','pago')->name('pago');});
Route::middleware(['auth','role:almacen'])->prefix('admin/existencias')->name('admin.existencias.')->controller(\App\Http\Controllers\Admin\ExistenciaController::class)->group(function(){Route::get('/','index')->name('index');Route::post('ubicaciones','ubicacion')->name('ubicacion');Route::post('traslados','trasladar')->name('trasladar');Route::post('conteos','contar')->name('contar');});
Route::middleware(['auth','role:cajero'])->prefix('admin/finanzas')->name('admin.finanzas.')->controller(\App\Http\Controllers\Admin\FinanzaController::class)->group(function(){Route::get('/','index')->name('index');Route::post('movimientos','movimiento')->name('movimiento');Route::post('gastos','gasto')->name('gasto');Route::put('cuentas/{comanda}/descuento','descuento')->name('descuento');Route::post('cuentas/{comanda}/devolver','devolver')->name('devolver');Route::post('cuentas/{comanda}/separar','separar')->name('separar');Route::put('cierres/{caja}/revisar','revisar')->name('revisar');});
Route::middleware(['auth','role:mesero,cocinero,capitan,cajero,almacen'])->prefix('admin/personal')->name('admin.personal.')->controller(\App\Http\Controllers\Admin\PersonalController::class)->group(function(){Route::get('/','index')->name('index');Route::post('turnos','turno')->name('turno');Route::put('turnos/{turno}','cancelar')->name('cancelar');Route::post('asistencia','marcar')->name('marcar');Route::post('incidencias','incidencia')->name('incidencia');Route::post('propinas','propina')->name('propina');});
