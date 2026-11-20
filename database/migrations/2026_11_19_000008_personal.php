<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('turnos_personal', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->string('area');
            $t->dateTime('inicio');
            $t->dateTime('fin');
            $t->string('estado')->default('asignado');
            $t->string('motivo')->nullable();
            $t->timestamps();
        });
        Schema::create('asistencias', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->dateTime('entrada');
            $t->dateTime('salida')->nullable();
            $t->timestamps();
        });
        Schema::create('incidencias_personal', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('registrada_por')->constrained('users')->restrictOnDelete();
            $t->date('fecha');
            $t->string('tipo');
            $t->string('detalle');
            $t->timestamps();
        });
        Schema::create('repartos_propinas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('caja_origen_id')->constrained('cajas')->restrictOnDelete();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('movimiento_id')->constrained('movimientos_caja')->restrictOnDelete();
            $t->decimal('importe', 12, 2);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repartos_propinas');
        Schema::dropIfExists('incidencias_personal');
        Schema::dropIfExists('asistencias');
        Schema::dropIfExists('turnos_personal');
    }
};
