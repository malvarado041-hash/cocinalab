<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipos', function (Blueprint $t) {
            $t->id();
            $t->string('nombre');
            $t->string('area');
            $t->string('estado')->default('operativo');
            $t->decimal('temperatura_min', 8, 2)->nullable();
            $t->decimal('temperatura_max', 8, 2)->nullable();
            $t->string('nota_estado')->nullable();
            $t->timestamps();
        });
        Schema::create('tareas_operacion', function (Blueprint $t) {
            $t->id();
            $t->string('nombre');
            $t->string('tipo');
            $t->string('area');
            $t->foreignId('responsable_id')->constrained('users')->restrictOnDelete();
            $t->string('frecuencia');
            $t->unsignedInteger('dia_semana')->default(1);
            $t->timestamps();
        });
        Schema::create('tarea_registros', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tarea_id')->constrained('tareas_operacion')->restrictOnDelete();
            $t->date('fecha');
            $t->string('estado')->default('pendiente');
            $t->foreignId('realizada_por')->nullable()->constrained('users')->restrictOnDelete();
            $t->foreignId('verificada_por')->nullable()->constrained('users')->restrictOnDelete();
            $t->text('observaciones')->nullable();
            $t->timestamps();
            $t->unique(['tarea_id', 'fecha']);
        });
        Schema::create('lecturas_temperatura', function (Blueprint $t) {
            $t->id();
            $t->foreignId('equipo_id')->constrained('equipos')->restrictOnDelete();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->decimal('temperatura', 8, 2);
            $t->boolean('fuera_rango');
            $t->timestamps();
        });
        Schema::create('incidencias_mantenimiento', function (Blueprint $t) {
            $t->id();
            $t->foreignId('equipo_id')->constrained('equipos')->restrictOnDelete();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->string('detalle');
            $t->string('prioridad');
            $t->string('estado')->default('abierta');
            $t->string('resolucion')->nullable();
            $t->date('programada_para')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incidencias_mantenimiento');
        Schema::dropIfExists('lecturas_temperatura');
        Schema::dropIfExists('tarea_registros');
        Schema::dropIfExists('tareas_operacion');
        Schema::dropIfExists('equipos');
    }
};
