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
