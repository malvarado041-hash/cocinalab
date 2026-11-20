<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zonas', function (Blueprint $t) {
            $t->id();
            $t->string('nombre')->unique();
            $t->timestamps();
        });
        Schema::table('mesas', function (Blueprint $t) {
            $t->foreignId('zona_id')->nullable()->constrained('zonas')->restrictOnDelete();
            $t->unsignedInteger('pos_x')->default(1);
            $t->unsignedInteger('pos_y')->default(1);
            $t->string('servicio')->default('disponible');
        });
        Schema::create('reservas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('mesa_id')->constrained('mesas')->restrictOnDelete();
            $t->string('nombre');
            $t->string('telefono', 40)->nullable();
            $t->unsignedInteger('personas');
            $t->dateTime('inicio');
            $t->dateTime('fin');
            $t->string('estado')->default('confirmada');
            $t->timestamps();
            $t->index(['mesa_id', 'inicio', 'fin']);
        });
        Schema::create('lista_espera', function (Blueprint $t) {
            $t->id();
            $t->string('nombre');
            $t->unsignedInteger('personas');
            $t->string('estado')->default('esperando');
            $t->foreignId('mesa_id')->nullable()->constrained('mesas')->restrictOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lista_espera');
        Schema::dropIfExists('reservas');
        Schema::table('mesas', function (Blueprint $t) {
            $t->dropConstrainedForeignId('zona_id');
            $t->dropColumn(['pos_x', 'pos_y', 'servicio']);
        });
        Schema::dropIfExists('zonas');
    }
};
