<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\PuestaMarchaController;
Route::middleware(['auth','role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('puesta-marcha',[PuestaMarchaController::class,'index'])->name('puesta-marcha');
    Route::put('puesta-marcha/recetas/{receta}',[PuestaMarchaController::class,'precio'])->name('puesta-marcha.precio');
});
