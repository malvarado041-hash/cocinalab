<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recetas', fn (Blueprint $t) => $t->string('estacion')->default('caliente'));
        Schema::table('comanda_items', fn (Blueprint $t) => $t->string('estacion')->default('caliente')->index());
    }

    public function down(): void
    {
        Schema::table('comanda_items', fn (Blueprint $t) => $t->dropColumn('estacion'));
        Schema::table('recetas', fn (Blueprint $t) => $t->dropColumn('estacion'));
    }
};
