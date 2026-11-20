<?php

use App\Http\Controllers\Admin\AlmacenController;
use App\Http\Controllers\Admin\CajaController;
use App\Http\Controllers\Admin\CocinaController;
use App\Http\Controllers\Admin\ComandaController;
use App\Http\Controllers\Admin\ConfiguracionController;
use App\Http\Controllers\Admin\IngredienteController;
use App\Http\Controllers\Admin\MesaController;
use App\Http\Controllers\Admin\MovimientoController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ProveedorController;
use App\Http\Controllers\Admin\RecetaController as AdminRecetaController;
use App\Http\Controllers\Admin\ReporteController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VentasController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\RecetaController;
use App\Models\AlmacenProducto;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

// Acceso
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.post');
Route::get('/olvide-mi-contrasena', [AuthController::class, 'showForgot'])->name('password.forgot');
Route::post('/olvide-mi-contrasena', [AuthController::class, 'forgot'])->name('password.forgot.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Zona privada (el rol almacen no entra aquí: solo tiene almacén y proveedores)
Route::middleware(['auth', 'deny.almacen'])->group(function () {
    Route::get('/home', [HomeController::class, 'index'])->name('home');
    Route::get('/recetas', [RecetaController::class, 'index'])->name('recetas.index');
    Route::get('/filtrar', [RecetaController::class, 'filtrar'])->name('recetas.filtrar');
    Route::get('/procedimiento', [RecetaController::class, 'show'])->name('recetas.show');
    Route::get('/usuario', [HomeController::class, 'usuario'])->name('usuario');
    Route::get('/info', [HomeController::class, 'info'])->name('info');
});

// Panel Admin (admin y sistemas; el rol almacen no entra)
Route::middleware(['auth', 'deny.almacen', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', fn () => view('admin.dashboard', [
        'totalUsers' => User::where(function ($q) {
            $q->where('role', '!=', 'sistemas')->orWhereNull('role');
        })->count(),
        'pendingUsers' => User::where('status', 'pendiente')->where(function ($q) {
            $q->where('role', '!=', 'sistemas')->orWhereNull('role');
        })->count(),
        'activeUsers' => User::where('status', 'activo')->where(function ($q) {
            $q->where('role', '!=', 'sistemas')->orWhereNull('role');
        })->count(),
        'recentUsers' => User::where(function ($q) {
            $q->where('role', '!=', 'sistemas')->orWhereNull('role');
        })->latest()->take(5)->get(),
        'bajoStockCount' => AlmacenProducto::bajoStock()->count(),
        'totalProductos' => AlmacenProducto::count(),
    ]))->name('dashboard');

    Route::get('configuracion', [ConfiguracionController::class, 'index'])->name('configuracion.index');
    Route::put('configuracion', [ConfiguracionController::class, 'update'])->name('configuracion.update');
    Route::get('auditoria', [ConfiguracionController::class, 'auditoria'])->name('auditoria');
    Route::get('reportes/ventas', [VentasController::class, 'index'])->name('reportes.ventas');
    Route::get('ingredientes', [IngredienteController::class, 'index'])->name('ingredientes.index');
    Route::put('ingredientes/{ingrediente}', [IngredienteController::class, 'update'])->name('ingredientes.update');
    Route::get('reportes/inventario', [ReporteController::class, 'inventario'])->name('reportes.inventario');
    Route::get('reportes/inventario/csv', [ReporteController::class, 'inventarioCsv'])->name('reportes.inventario.csv');

    Route::get('users/dados-de-baja', [UserController::class, 'trashed'])->name('users.trashed');
    Route::put('users/{id}/restaurar', [UserController::class, 'restore'])->name('users.restore');
    Route::delete('users/{id}/eliminar-definitivo', [UserController::class, 'forceDestroy'])->name('users.forceDestroy');
    Route::resource('users', UserController::class)->except(['create', 'store']);

    Route::get('recetas/dadas-de-baja', [AdminRecetaController::class, 'trashed'])->name('recetas.trashed');
    Route::put('recetas/{id}/restaurar', [AdminRecetaController::class, 'restore'])->name('recetas.restore');
    Route::delete('recetas/{id}/eliminar-definitivo', [AdminRecetaController::class, 'forceDestroy'])->name('recetas.forceDestroy');
    Route::resource('recetas', AdminRecetaController::class);

    Route::get('/perfil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/perfil', [ProfileController::class, 'update'])->name('profile.update');
});

// Módulos operativos: accesibles para admin, sistemas y rol almacen.
// El rol almacen SOLO tiene acceso a almacén y proveedores.
Route::middleware(['auth', 'role:almacen'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('movimientos', [MovimientoController::class, 'index'])->name('movimientos.index');
    Route::post('movimientos', [MovimientoController::class, 'store'])->name('movimientos.store');
    Route::get('almacen/dados-de-baja', [AlmacenController::class, 'trashed'])->name('almacen.trashed');
    Route::put('almacen/{id}/restaurar', [AlmacenController::class, 'restore'])->name('almacen.restore');
    Route::delete('almacen/{id}/eliminar-definitivo', [AlmacenController::class, 'forceDestroy'])->name('almacen.forceDestroy');
    Route::resource('almacen', AlmacenController::class);

    Route::get('proveedores/dados-de-baja', [ProveedorController::class, 'trashed'])->name('proveedores.trashed');
    Route::put('proveedores/{id}/restaurar', [ProveedorController::class, 'restore'])->name('proveedores.restore');
    Route::delete('proveedores/{id}/eliminar-definitivo', [ProveedorController::class, 'forceDestroy'])->name('proveedores.forceDestroy');
    Route::resource('proveedores', ProveedorController::class)->parameters(['proveedores' => 'proveedor']);
});

// Operación del restaurante: cuentas y cocina.
// Accesible para mesero, cocinero, capitán, cajero (+ admin y sistemas).
// El rol almacen no entra (deny.almacen).
Route::middleware(['auth', 'deny.almacen', 'role:mesero,cocinero,capitan,cajero'])
    ->prefix('admin')->name('admin.')->group(function () {
        Route::get('cocina', [CocinaController::class, 'index'])->name('cocina.index');
        Route::put('cocina/items/{item}/avanzar', [CocinaController::class, 'avanzar'])->name('cocina.avanzar');

        Route::get('comandas/dadas-de-baja', [ComandaController::class, 'trashed'])->name('comandas.trashed');
        Route::put('comandas/{id}/restaurar', [ComandaController::class, 'restore'])->name('comandas.restore');
        Route::delete('comandas/{id}/eliminar-definitivo', [ComandaController::class, 'forceDestroy'])->name('comandas.forceDestroy');
        Route::put('comandas/{comanda}/enviar-cocina', [ComandaController::class, 'enviarCocina'])->name('comandas.enviar-cocina');
        Route::put('comandas/{comanda}/marcar-servida', [ComandaController::class, 'marcarServida'])->name('comandas.marcar-servida');
        Route::put('comandas/{comanda}/cancelar', [ComandaController::class, 'cancelar'])->name('comandas.cancelar');
        Route::post('comandas/{comanda}/items', [ComandaController::class, 'addItem'])->name('comandas.items.store');
        Route::delete('comandas/{comanda}/items/{item}', [ComandaController::class, 'removeItem'])->name('comandas.items.destroy');
        Route::resource('comandas', ComandaController::class);
    });

Route::middleware(['auth', 'role:mesero,capitan,cajero'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('mesas', [MesaController::class, 'index'])->name('mesas.index');
    Route::post('mesas', [MesaController::class, 'store'])->name('mesas.store');
    Route::put('mesas/comandas/{comanda}/asignar', [MesaController::class, 'asignar'])->name('mesas.asignar');
    Route::post('comandas/{comanda}/unir', [ComandaController::class, 'unir'])->name('comandas.unir');
    Route::post('comandas/{comanda}/dividir', [ComandaController::class, 'dividir'])->name('comandas.dividir');
});
Route::middleware(['auth', 'role:cajero'])->prefix('admin/caja')->name('admin.caja.')->group(function () {
    Route::get('/', [CajaController::class, 'index'])->name('index');
    Route::post('abrir', [CajaController::class, 'abrir'])->name('abrir');
    Route::put('{caja}/cerrar', [CajaController::class, 'cerrar'])->name('cerrar');
    Route::post('comandas/{comanda}/cobrar', [CajaController::class, 'cobrar'])->name('cobrar');
    Route::get('comandas/{comanda}/ticket', [CajaController::class, 'ticket'])->name('ticket');
});

require __DIR__.'/restaurante.php';
