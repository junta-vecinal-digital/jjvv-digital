<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Cita extends Model
{
    protected $fillable = ['inicio', 'fin', 'habilitada', 'socio_id', 'creado_por'];

    protected $casts = [
        'inicio' => 'datetime',
        'fin' => 'datetime',
        'habilitada' => 'boolean',
        'socio_id' => 'integer',
    ];

    public function socio(): BelongsTo
    {
        return $this->belongsTo(Socio::class);
    }

    public static function serializar(callable $operacion): mixed
    {
        return DB::transaction(function () use ($operacion) {
            // Un mismo bloqueo para reservar, publicar cupos y resolver la firma, incluso en SQLite.
            DB::table('parametros')->where('clave', 'sede_hora_inicio')->update(['valor' => DB::raw('valor')]);

            return $operacion();
        });
    }

    public function cerrar(string $estado, ?string $motivo = null): void
    {
        DB::table('historial_citas')->insert([
            'socio_id' => $this->socio_id,
            'inicio' => $this->inicio,
            'fin' => $this->fin,
            'estado' => $estado,
            'motivo' => $motivo,
            'registrado_por' => auth()->id(),
            'created_at' => now(),
        ]);
        $this->update(['socio_id' => null]);
    }
}
