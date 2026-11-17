<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SolicitudInsumo extends Model
{
    use Auditable;

    protected $table = 'solicitudes_insumos';
    protected $guarded = ['id'];
    protected $casts = [
        'fecha_comprometida' => 'date', 'fecha_entrega' => 'date', 'fecha_devolucion' => 'date', 'aprobado_en' => 'datetime',
        'monto' => 'integer', 'garantia' => 'integer', 'tarifa_fija' => 'boolean',
        'pago_registrado_en' => 'datetime', 'pago_validado_en' => 'datetime', 'fecha_pago' => 'date',
    ];

    public const ESTADOS = ['pendiente' => 'Pendiente', 'aprobado' => 'Aprobado · unidades reservadas', 'entregado' => 'Entregado', 'devuelto' => 'Devuelto'];

    public function registrarRecepcion(User $autor): void
    {
        if ($this->pago_registrado_en || ! $this->requierePago()) return;
        abort_unless($this->pago_validado_en && $this->fecha_pago, 422);
        $this->update(['pago_registrado_en' => now(), 'pago_registrado_por' => $autor->id]);
        if ($this->monto > 0) Ingreso::create([
            'solicitud_insumo_id' => $this->id, 'concepto' => 'prestamo_insumos', 'monto' => $this->monto,
            'fecha_pago' => $this->fecha_pago, 'medio_pago' => $this->medio_pago, 'talonario' => $this->talonario,
            'numero_transaccion' => $this->numero_transaccion, 'comprobante_path' => $this->comprobante_path,
            'observaciones' => 'Préstamo de insumos #'.$this->id.'. Garantía separada de los ingresos.',
            'registrado_por' => $autor->id,
        ]);
        if ($this->garantia > 0) Garantia::create([
            'solicitud_insumo_id' => $this->id, 'monto' => $this->garantia, 'estado' => 'recibida',
            'recibida_en' => $this->pago_validado_en, 'validado_por' => $this->pago_validado_por,
            'registrada_en' => now(), 'registrada_por' => $autor->id, 'fecha_pago' => $this->fecha_pago,
            'medio_pago' => $this->medio_pago, 'talonario' => $this->talonario,
        ]);
    }

    public function lineas(): HasMany
    {
        return $this->hasMany(SolicitudInsumoLinea::class);
    }

    public function atrasado(): bool
    {
        return $this->estado === 'entregado' && $this->fecha_comprometida->lt(today());
    }

    public function requierePago(): bool
    {
        return $this->monto > 0 || $this->garantia > 0;
    }

    public function puedeEntregarse(): bool
    {
        return $this->estado === 'aprobado' && (! $this->requierePago() || $this->pago_validado_en !== null);
    }

    public function ingresos(): HasMany
    {
        return $this->hasMany(Ingreso::class);
    }

    public function garantiaRecibida(): HasOne
    {
        return $this->hasOne(Garantia::class);
    }
}
