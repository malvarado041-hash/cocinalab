<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ordenes_compra', function (Blueprint $t) {
            $t->id();
            $t->foreignId('proveedor_id')->constrained('proveedores')->restrictOnDelete();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->string('estado')->default('solicitada');
            $t->text('motivo');
            $t->timestamps();
        });
        Schema::create('compra_lineas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('orden_id')->constrained('ordenes_compra')->restrictOnDelete();
            $t->foreignId('producto_id')->constrained('almacen_productos')->restrictOnDelete();
            $t->decimal('cantidad', 14, 6);
            $t->decimal('recibida', 14, 6)->default(0);
            $t->decimal('devuelta', 14, 6)->default(0);
            $t->decimal('precio', 12, 4);
        });
        Schema::create('compra_recepciones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('linea_id')->constrained('compra_lineas')->restrictOnDelete();
            $t->string('referencia')->unique();
            $t->string('factura')->nullable();
            $t->foreignId('lote_id')->constrained('lotes_inventario')->restrictOnDelete();
            $t->decimal('cantidad', 14, 6);
            $t->decimal('devuelta', 14, 6)->default(0);
            $t->timestamps();
        });
        Schema::create('proveedor_pagos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('proveedor_id')->constrained('proveedores')->restrictOnDelete();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->decimal('importe', 12, 2);
            $t->string('referencia')->unique();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proveedor_pagos');
        Schema::dropIfExists('compra_recepciones');
        Schema::dropIfExists('compra_lineas');
        Schema::dropIfExists('ordenes_compra');
    }
};
