<?php

namespace App\Jobs;

use App\Models\NotificacionWhatsapp;
use App\Services\WhatsAppService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class EnviarRecordatorioInspeccionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;
    public int $timeout = 45;

    public function __construct(
        public int $notificacionId
    ) {}

    public function handle(WhatsAppService $whatsAppService): void
    {
        $notificacion = NotificacionWhatsapp::find($this->notificacionId);

        if (!$notificacion) {
            return;
        }

        if (!$notificacion->telefono) {
            $notificacion->update([
                'estado'        => 'sin_celular',
                'respuesta_api' => 'El cliente no tiene un número de celular válido registrado.',
            ]);
            return;
        }

        $resultado = $whatsAppService->enviarMensaje($notificacion->telefono, $notificacion->mensaje);

        if ($resultado['exitoso']) {
            $notificacion->update([
                'telefono'      => $resultado['telefono'] ?? $notificacion->telefono,
                'estado'        => 'enviado',
                'respuesta_api' => $resultado['mensaje'] ?? 'Enviado correctamente.',
                'enviado_en'    => now(),
            ]);
        } else {
            $notificacion->update([
                'telefono'      => $resultado['telefono'] ?? $notificacion->telefono,
                'estado'        => 'fallido',
                'respuesta_api' => $resultado['error'] ?? 'Error desconocido al enviar.',
            ]);
        }
    }
}
