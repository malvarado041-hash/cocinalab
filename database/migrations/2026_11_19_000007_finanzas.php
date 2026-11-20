<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comandas', function (Blueprint $t) {
            $t->decimal('descuento', 12, 2)->default(0);
            $t->string('descuento_motivo')->nullable();
            $t->decimal('propina', 12, 2)->default(0);
        });
        Schema::table('cobros', fn (Blueprint $t) => $t->decimal('propina', 12, 2)->default(0));
        Schema::table('cajas', function (Blueprint $t) {
            $t->json('denominaciones')->nullable();
            $t->foreignId('revisada_por')->nullable()->constrained('users')->restrictOnDelete();
            $t->string('revision')->nullable();
        });
        Schema::create('movimientos_caja', function (Blueprint $t) {
            $t->id();
            $t->foreignId('caja_id')->constrained('cajas')->restrictOnDelete();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->string('tipo');
            $t->decimal('importe', 12, 2);
            $t->string('motivo');
            $t->string('referencia')->unique();
            $t->timestamps();
        });
        Schema::create('gastos_restaurante', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('movimiento_id')->nullable()->constrained('movimientos_caja')->restrictOnDelete();
            $t->date('fecha');
            $t->string('categoria');
            $t->decimal('importe', 12, 2);
            $t->string('descripcion');
            $t->string('referencia')->unique();
            $t->timestamps();
        });
        Schema::create('devoluciones_caja', function (Blueprint $t) {
            $t->id();
            $t->decimal('propina', 12, 2)->default(0);
            $t->foreignId('comanda_id')->constrained('comandas')->restrictOnDelete();
            $t->foreignId('caja_id')->constrained('cajas')->restrictOnDelete();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->string('metodo');
            $t->decimal('importe', 12, 2);
            $t->string('motivo');
            $t->string('referencia')->unique();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devoluciones_caja');
        Schema::dropIfExists('gastos_restaurante');
        Schema::dropIfExists('movimientos_caja');
        Schema::table('cajas', function (Blueprint $t) {
            $t->dropConstrainedForeignId('revisada_por');
            $t->dropColumn(['denominaciones', 'revision']);
        });
        Schema::table('cobros', fn (Blueprint $t) => $t->dropColumn('propina'));
        Schema::table('comandas', fn (Blueprint $t) => $t->dropColumn(['descuento', 'descuento_motivo', 'propina']));
    }
};
