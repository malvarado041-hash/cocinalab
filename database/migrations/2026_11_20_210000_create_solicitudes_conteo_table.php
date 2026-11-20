<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('solicitudes_conteo', function (Blueprint $t) {
            $t->id();
            $t->foreignId('producto_id')->constrained('almacen_productos');
            $t->foreignId('ubicacion_id')->nullable()->constrained('ubicaciones');
            $t->foreignId('user_id')->constrained('users');
            $t->decimal('teorico', 16, 6);
            $t->decimal('real', 16, 6);
            $t->string('motivo');
            $t->string('estado')->default('pendiente');
            $t->foreignId('aprobado_por')->nullable()->constrained('users');
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('solicitudes_conteo'); }
};
