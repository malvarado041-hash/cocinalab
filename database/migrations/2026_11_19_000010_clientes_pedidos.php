<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clientes', function (Blueprint $t) {
            $t->id();
            $t->string('nombre');
            $t->string('telefono', 40)->nullable();
            $t->string('email')->nullable()->unique();
            $t->boolean('consentimiento_contacto')->default(false);
            $t->timestamps();
        });
        Schema::table('reservas', fn (Blueprint $t) => $t->foreignId('cliente_id')->nullable()->constrained('clientes')->restrictOnDelete());
        Schema::table('comandas', function (Blueprint $t) {
            $t->foreignId('cliente_id')->nullable()->constrained('clientes')->restrictOnDelete();
            $t->decimal('cargo_envio', 12, 2)->default(0);
        });
        Schema::create('pedidos_externos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('comanda_id')->unique()->constrained('comandas')->restrictOnDelete();
            $t->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
            $t->string('canal');
            $t->string('estado')->default('confirmado');
            $t->string('direccion')->nullable();
            $t->string('repartidor')->nullable();
            $t->dateTime('prometido_para')->nullable();
            $t->string('referencia')->unique();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pedidos_externos');
        Schema::table('comandas', function (Blueprint $t) {
            $t->dropConstrainedForeignId('cliente_id');
            $t->dropColumn('cargo_envio');
        });
        Schema::table('reservas', fn (Blueprint $t) => $t->dropConstrainedForeignId('cliente_id'));
        Schema::dropIfExists('clientes');
    }
};
