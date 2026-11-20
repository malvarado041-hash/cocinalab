<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recetas', function (Blueprint $t) {
            $t->boolean('vendible')->default(true);
            $t->boolean('es_extra')->default(false);
            $t->text('alergenos')->nullable();
            $t->string('categoria_menu')->nullable();
        });
        Schema::table('comanda_items', function (Blueprint $t) {
            $t->foreignId('extra_receta_id')->nullable()->constrained('recetas')->restrictOnDelete();
            $t->string('extra_nombre')->nullable();
        });
        Schema::create('receta_componentes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('receta_id')->constrained('recetas')->restrictOnDelete();
            $t->foreignId('base_id')->constrained('recetas')->restrictOnDelete();
            $t->decimal('porciones', 12, 4);
        });
        Schema::create('producciones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('receta_id')->constrained('recetas')->restrictOnDelete();
            $t->foreignId('almacen_producto_id')->constrained('almacen_productos')->restrictOnDelete();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->decimal('porciones', 12, 4);
            $t->decimal('cantidad_real', 14, 6);
            $t->string('lote');
            $t->date('caducidad')->nullable();
            $t->timestamps();
        });
        Schema::table('movimientos_inventario', fn (Blueprint $t) => $t->foreignId('produccion_id')->nullable()->constrained('producciones')->restrictOnDelete());
    }

    public function down(): void
    {
        Schema::table('movimientos_inventario', fn (Blueprint $t) => $t->dropConstrainedForeignId('produccion_id'));
        Schema::dropIfExists('producciones');
        Schema::dropIfExists('receta_componentes');
        Schema::table('comanda_items', function (Blueprint $t) {
            $t->dropConstrainedForeignId('extra_receta_id');
            $t->dropColumn('extra_nombre');
        });
        Schema::table('recetas', fn (Blueprint $t) => $t->dropColumn(['vendible', 'es_extra', 'alergenos', 'categoria_menu']));
    }
};
