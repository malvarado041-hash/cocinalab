<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('comanda_items', function (Blueprint $t) {
            $t->timestamp('enviada_at')->nullable()->index();
            $t->unsignedInteger('comensal')->default(1);
            $t->string('motivo_cancelacion')->nullable();
        });
        DB::statement("UPDATE comanda_items i JOIN comandas c ON c.id=i.comanda_id SET i.enviada_at=COALESCE(c.enviada_at,c.created_at) WHERE c.estado IN ('en_cocina','lista','servida')");
    }

    public function down(): void
    {
        Schema::table('comanda_items', fn (Blueprint $t) => $t->dropColumn(['enviada_at', 'comensal', 'motivo_cancelacion']));
    }
};
