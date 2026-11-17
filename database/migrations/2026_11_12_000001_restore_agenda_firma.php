<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('citas', function (Blueprint $table) {
            $table->dateTime('fin')->nullable();
            $table->boolean('habilitada')->default(true);
        });

        DB::table('citas')->orderBy('id')->each(function ($cita) {
            DB::table('citas')->where('id', $cita->id)->update([
                'fin' => Carbon::parse($cita->inicio)->addMinutes(15),
            ]);
        });

        Schema::create('historial_citas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('socio_id')->nullable()->constrained('socios')->nullOnDelete();
            $table->dateTime('inicio');
            $table->dateTime('fin');
            $table->string('estado', 30);
            $table->string('motivo', 500)->nullable();
            $table->foreignId('registrado_por')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at');
        });

        // Los registros anteriores no indican asistencia. No inferir que hubo firma o inasistencia.
        DB::table('citas')->whereNotNull('socio_id')->eachById(function ($cita) {
            $porFirmar = DB::table('socios')->where('id', $cita->socio_id)->where('estado', 'por_firmar')->exists();
            if (Carbon::parse($cita->inicio)->isPast() || ! $porFirmar) {
                DB::table('historial_citas')->insert([
                    'socio_id' => $cita->socio_id, 'inicio' => $cita->inicio, 'fin' => $cita->fin,
                    'estado' => 'historica', 'motivo' => 'Cita conservada desde la agenda anterior, sin resultado registrado.',
                    'registrado_por' => null, 'created_at' => now(),
                ]);
                DB::table('citas')->where('id', $cita->id)->update(['socio_id' => null, 'habilitada' => false]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historial_citas');
        Schema::table('citas', fn (Blueprint $table) => $table->dropColumn(['fin', 'habilitada']));
    }
};
