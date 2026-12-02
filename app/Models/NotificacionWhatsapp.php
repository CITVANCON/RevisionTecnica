<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificacionWhatsapp extends Model
{
    protected $table = 'notificaciones_whatsapp';

    protected $fillable = [
        'inspeccion_maestra_id',
        'placa_vehiculo',
        'telefono',
        'ventana_dias',
        'mensaje',
        'estado',
        'respuesta_api',
        'enviado_en',
    ];

    protected $casts = [
        'enviado_en' => 'datetime',
    ];

    public function inspeccion(): BelongsTo
    {
        return $this->belongsTo(InspeccionMaestra::class, 'inspeccion_maestra_id');
    }
}
