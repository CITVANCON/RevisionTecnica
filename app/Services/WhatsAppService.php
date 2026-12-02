<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

class WhatsAppService
{
    protected string $baseUrl;
    protected int $delayMin;
    protected int $delayMax;

    public function __construct()
    {
        $this->baseUrl  = rtrim(config('services.whatsapp.url', 'http://127.0.0.1:3000'), '/');
        $this->delayMin = max(2, (int) config('services.whatsapp.delay_min', 8));
        $this->delayMax = max($this->delayMin, (int) config('services.whatsapp.delay_max', 16));
    }

    public function estaConectado(): bool
    {
        try {
            $response = Http::timeout(5)->get("{$this->baseUrl}/status");

            if (!$response->successful()) {
                return false;
            }

            return (bool) ($response->json('conectado') ?? false);
        } catch (Throwable $e) {
            return false;
        }
    }

    public function normalizarTelefono(?string $telefono): ?string
    {
        if (!$telefono) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $telefono);

        if (!$digits) {
            return null;
        }

        // Celular peruano de 9 dígitos (inicia con 9) -> antepone código de país 51
        if (strlen($digits) === 9 && str_starts_with($digits, '9')) {
            return '51' . $digits;
        }

        // Si ya viene con 51 y 11 dígitos en total
        if (strlen($digits) === 11 && str_starts_with($digits, '519')) {
            return $digits;
        }

        return strlen($digits) >= 9 ? $digits : null;
    }

    public function calcularDelayAleatorio(): int
    {
        return random_int($this->delayMin, $this->delayMax);
    }

    public function enviarMensaje(string $telefono, string $mensaje): array
    {
        $numeroNormalizado = $this->normalizarTelefono($telefono);

        if (!$numeroNormalizado) {
            return [
                'exitoso'  => false,
                'telefono' => null,
                'error'    => 'Número de celular inválido o vacío.',
            ];
        }

        try {
            $response = Http::timeout(25)
                ->acceptJson()
                ->post("{$this->baseUrl}/send", [
                    'telefono' => $numeroNormalizado,
                    'mensaje'  => $mensaje,
                ]);

            $data = $response->json() ?? [];

            if ($response->successful() && !empty($data['exitoso'])) {
                return [
                    'exitoso'  => true,
                    'telefono' => $numeroNormalizado,
                    'mensaje'  => $data['mensaje'] ?? 'Mensaje enviado correctamente.',
                ];
            }

            return [
                'exitoso'  => false,
                'telefono' => $numeroNormalizado,
                'error'    => $data['error'] ?? ('Error HTTP ' . $response->status() . ' al enviar por WhatsApp.'),
            ];
        } catch (Throwable $e) {
            return [
                'exitoso'  => false,
                'telefono' => $numeroNormalizado,
                'error'    => 'No se pudo conectar con el servicio de WhatsApp: ' . $e->getMessage(),
            ];
        }
    }
}