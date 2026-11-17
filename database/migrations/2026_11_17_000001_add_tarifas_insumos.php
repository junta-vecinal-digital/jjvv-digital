<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tipos_insumo', function (Blueprint $table) {
            $table->unsignedInteger('precio_unitario')->nullable();
            $table->json('tramos')->nullable();
        });
        Schema::table('solicitudes_insumos', fn (Blueprint $table) => $table->boolean('tarifa_fija')->default(false));
        Schema::table('solicitud_insumo_lineas', fn (Blueprint $table) => $table->unsignedInteger('precio_unitario')->nullable());
    }

    public function down(): void
    {
        Schema::table('solicitud_insumo_lineas', fn (Blueprint $table) => $table->dropColumn('precio_unitario'));
        Schema::table('solicitudes_insumos', fn (Blueprint $table) => $table->dropColumn('tarifa_fija'));
        Schema::table('tipos_insumo', fn (Blueprint $table) => $table->dropColumn(['precio_unitario', 'tramos']));
    }
};
