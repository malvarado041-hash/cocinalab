<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ubicaciones', function (Blueprint $t) {
            $t->id();
            $t->string('nombre')->unique();
            $t->string('estacion')->nullable()->unique();
            $t->timestamps();
        });
        Schema::create('existencias_area', function (Blueprint $t) {
            $t->id();
            $t->foreignId('producto_id')->constrained('almacen_productos')->restrictOnDelete();
            $t->foreignId('ubicacion_id')->constrained('ubicaciones')->restrictOnDelete();
            $t->decimal('cantidad', 14, 6)->default(0);
            $t->unique(['producto_id', 'ubicacion_id']);
        });
        Schema::create('ubicacion_lotes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('lote_id')->constrained('lotes_inventario')->restrictOnDelete();
            $t->foreignId('ubicacion_id')->constrained('ubicaciones')->restrictOnDelete();
            $t->decimal('cantidad', 14, 6)->default(0);
            $t->unique(['lote_id', 'ubicacion_id']);
        });
        Schema::table('movimientos_inventario', fn (Blueprint $t) => $t->foreignId('ubicacion_id')->nullable()->constrained('ubicaciones')->restrictOnDelete());
        Schema::create('traslados_inventario', function (Blueprint $t) {
            $t->id();
            $t->foreignId('producto_id')->constrained('almacen_productos')->restrictOnDelete();
            $t->foreignId('origen_id')->nullable()->constrained('ubicaciones')->restrictOnDelete();
            $t->foreignId('destino_id')->nullable()->constrained('ubicaciones')->restrictOnDelete();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->decimal('cantidad', 14, 6);
            $t->string('motivo');
            $t->timestamps();
        });
        Schema::create('traslado_lotes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('traslado_id')->constrained('traslados_inventario')->restrictOnDelete();
            $t->foreignId('lote_id')->constrained('lotes_inventario')->restrictOnDelete();
            $t->decimal('cantidad', 14, 6);
        });
        Schema::create('conteos_inventario', function (Blueprint $t) {
            $t->id();
            $t->foreignId('producto_id')->constrained('almacen_productos')->restrictOnDelete();
            $t->foreignId('ubicacion_id')->nullable()->constrained('ubicaciones')->restrictOnDelete();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->decimal('teorico', 14, 6);
            $t->decimal('real', 14, 6);
            $t->string('motivo');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conteos_inventario');
        Schema::dropIfExists('traslado_lotes');
        Schema::dropIfExists('traslados_inventario');
        Schema::table('movimientos_inventario', fn (Blueprint $t) => $t->dropConstrainedForeignId('ubicacion_id'));
        Schema::dropIfExists('ubicacion_lotes');
        Schema::dropIfExists('existencias_area');
        Schema::dropIfExists('ubicaciones');
    }
};
