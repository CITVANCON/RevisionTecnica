<?php

namespace App\Livewire;

use App\Exports\InspeccionesVencidasExport;
use App\Jobs\EnviarRecordatorioInspeccionJob;
use App\Models\InspeccionMaestra;
use App\Models\NotificacionWhatsapp;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Component;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class ReporteInspeccionesVencidas extends Component
{
    use WithPagination;

    //public $filtro = 'vencidos';
    public $filtro = '7dias';
    public $search = '';
    public $fecha_inicio = null;
    public $fecha_fin = null;

    public $notificacionFeedback = null;
    public $notificacionTipo = 'info'; // success, warning, error, info

    protected $paginationTheme = 'tailwind';

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingFiltro()
    {
        $this->resetPage();
    }

    public function updatingFechaInicio()
    {
        $this->resetPage();
    }

    public function updatingFechaFin()
    {
        $this->resetPage();
    }

    protected function buildQuery(): Builder
    {
        $query = InspeccionMaestra::query()
            ->with('ultimaNotificacionWhatsapp')
            ->whereNull('fecha_anulacion')
            ->where('resultado_estado', 'A');

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('placa_vehiculo', 'like', '%' . $this->search . '%')
                    ->orWhere('propietario_nombre', 'like', '%' . $this->search . '%')
                    ->orWhere('propietario_documento', 'like', '%' . $this->search . '%');
            });
        }

        if ($this->fecha_inicio || $this->fecha_fin) {
            if ($this->fecha_inicio && $this->fecha_fin) {
                $query->whereBetween('fecha_vencimiento', [
                    $this->fecha_inicio,
                    $this->fecha_fin,
                ]);
            } elseif ($this->fecha_inicio) {
                $query->whereDate('fecha_vencimiento', '>=', $this->fecha_inicio);
            } elseif ($this->fecha_fin) {
                $query->whereDate('fecha_vencimiento', '<=', $this->fecha_fin);
            }
        } else {
            $hoy = Carbon::today();

            if ($this->filtro === '15dias') {
                $query->whereBetween('fecha_vencimiento', [
                    $hoy->toDateString(),
                    $hoy->copy()->addDays(15)->toDateString(),
                ]);
            } elseif ($this->filtro === '30dias') {
                $query->whereBetween('fecha_vencimiento', [
                    $hoy->toDateString(),
                    $hoy->copy()->addDays(30)->toDateString(),
                ]);
            } else {
                $query->whereBetween('fecha_vencimiento', [
                    $hoy->toDateString(),
                    $hoy->copy()->addDays(7)->toDateString(),
                ]);
            }
        }

        return $query->orderBy('fecha_vencimiento', 'asc');
    }

    protected function construirMensaje(InspeccionMaestra $inspeccion): string
    {
        $nombreRaw = trim($inspeccion->propietario_nombre ?: '');
        $documento = preg_replace('/\D+/', '', (string) $inspeccion->propietario_documento);
        $placa = strtoupper(trim($inspeccion->placa_vehiculo));
        $fechaVenc = Carbon::parse($inspeccion->fecha_vencimiento)->format('d/m/Y');
        $diasRestantes = max(
            0,
            (int) Carbon::today()->diffInDays(Carbon::parse($inspeccion->fecha_vencimiento)->startOfDay(), false)
        );

        $esEmpresa = strlen($documento) === 11 && str_starts_with($documento, '20')
            || preg_match('/\b(S\.?A\.?C\.?|S\.?A\.?|S\.?R\.?L\.?|E\.?I\.?R\.?L\.?|S\.?A\.?A\.?)\b/i', $nombreRaw);

        if ($esEmpresa && $nombreRaw !== '') {
            $saludo = "Estimados *{$nombreRaw}*";
        } elseif ($nombreRaw !== '') {
            $saludo = "Estimado/a *{$nombreRaw}*";
        } else {
            $saludo = "Estimado cliente";
        }

        $vencimientoTexto = $diasRestantes === 0
            ? "vence *hoy ({$fechaVenc})*"
            : "vence en *{$diasRestantes} " . ($diasRestantes === 1 ? 'día' : 'días') . " ({$fechaVenc})*";

        $direccionTexto = 'REVISIONES TÉCNICAS "CITV ANCÓN", Au. Panamericana N Mz. 4, Ancón 07076';
        $ubicacionUrl = 'https://www.google.com/maps/search/?api=1&query=' . urlencode($direccionTexto);

        return "{$saludo}, le saludamos de *CITV ANCÓN*.\n"
            . "Le recordamos que la inspección técnica vehicular de la unidad de placa *{$placa}* {$vencimientoTexto}.\n"
            . "Lo esperamos en nuestra planta para pasar su revisión a tiempo:\n"
            . "📍 *REVISIONES TÉCNICAS \"CITV ANCÓN\"*\n"
            . "Av. Panamericana N Mz. 4, Ancón 07076\n"
            . "{$ubicacionUrl}";
    }

    public function enviarRecordatorios(WhatsAppService $whatsAppService)
    {
        if (!$whatsAppService->estaConectado()) {
            $this->notificacionTipo = 'error';
            $this->notificacionFeedback = 'El servicio de WhatsApp no está conectado. Verifica que Node esté ejecutándose en http://127.0.0.1:3000 y que la sesión esté vinculada.';
            return;
        }

        /** @var Collection<int, InspeccionMaestra> $registros */
        $registros = $this->buildQuery()->get();

        if ($registros->isEmpty()) {
            $this->notificacionTipo = 'warning';
            $this->notificacionFeedback = 'No hay registros en el resultado actual para enviar recordatorios.';
            return;
        }

        $encolados = 0;
        $omitidosPorEnvioPrevio = 0;
        $sinCelular = 0;
        $delayAcumulado = 0;

        foreach ($registros as $inspeccion) {
            $yaNotificadoReciente = NotificacionWhatsapp::where('inspeccion_maestra_id', $inspeccion->id)
                ->whereIn('estado', ['enviado', 'pendiente'])
                ->where('created_at', '>=', now()->subDays(3))
                ->exists();

            if ($yaNotificadoReciente) {
                $omitidosPorEnvioPrevio++;
                continue;
            }

            $telefonoNormalizado = $whatsAppService->normalizarTelefono($inspeccion->propietario_celular);
            $mensaje = $this->construirMensaje($inspeccion);

            $notificacion = NotificacionWhatsapp::create([
                'inspeccion_maestra_id' => $inspeccion->id,
                'placa_vehiculo'        => $inspeccion->placa_vehiculo,
                'telefono'              => $telefonoNormalizado,
                'ventana_dias'          => ($this->fecha_inicio || $this->fecha_fin) ? 'rango_fechas' : $this->filtro,
                'mensaje'               => $mensaje,
                'estado'                => $telefonoNormalizado ? 'pendiente' : 'sin_celular',
                'respuesta_api'         => $telefonoNormalizado ? 'Encolado para envío.' : 'Sin número de celular válido.',
            ]);

            if (!$telefonoNormalizado) {
                $sinCelular++;
                continue;
            }

            $pausa = $whatsAppService->calcularDelayAleatorio();
            $delayAcumulado += $pausa;

            EnviarRecordatorioInspeccionJob::dispatch($notificacion->id)
                ->delay(now()->addSeconds($delayAcumulado));

            $encolados++;
        }

        /*$this->notificacionTipo = $encolados > 0 ? 'success' : 'warning';
        $this->notificacionFeedback = "Proceso iniciado: {$encolados} mensaje(s) encolado(s) con pausa escalonada entre envíos"
            . ($omitidosPorEnvioPrevio > 0 ? ", {$omitidosPorEnvioPrevio} omitido(s) por ya tener envío reciente" : "")
            . ($sinCelular > 0 ? ", {$sinCelular} sin celular válido" : "")
            . ". Asegúrate de mantener activo el worker de colas (`php artisan queue:work`).";*/
        $this->notificacionTipo = $encolados > 0 ? 'success' : 'warning';
        $this->notificacionFeedback = "Se programaron {$encolados} recordatorio(s) de WhatsApp para envío gradual"
            . ($omitidosPorEnvioPrevio > 0 ? ", se omitieron {$omitidosPorEnvioPrevio} por ya haber sido notificados recientemente" : "")
            . ($sinCelular > 0 ? " y {$sinCelular} registro(s) no cuentan con celular válido" : "")
            . ". Los mensajes se irán enviando automáticamente uno a uno y el estado se actualizará en la tabla.";
    }

    public function render()
    {
        $inspecciones = $this->buildQuery()->paginate(15);

        $inspecciones->getCollection()->transform(function ($item) {
            $dias = Carbon::today()->diffInDays(Carbon::parse($item->fecha_vencimiento)->startOfDay(), false);
            $item->dias_restantes = (int) $dias;
            return $item;
        });

        return view('livewire.reporte-inspecciones-vencidas', [
            'inspecciones' => $inspecciones,
        ]);
    }

    /*public function render()
    {
        $query = InspeccionMaestra::query()
            ->whereNull('fecha_anulacion')
            ->where('resultado_estado', 'A');

        // 🔎 BUSQUEDA
        if ($this->search) {
            $query->where(function ($q) {
                $q->where('placa_vehiculo', 'like', '%' . $this->search . '%')
                    ->orWhere('propietario_nombre', 'like', '%' . $this->search . '%')
                    ->orWhere('propietario_documento', 'like', '%' . $this->search . '%');
            });
        }

        // 📅 RANGO DE FECHAS (prioridad alta)
        if ($this->fecha_inicio || $this->fecha_fin) {

            if ($this->fecha_inicio && $this->fecha_fin) {
                $query->whereBetween('fecha_vencimiento', [
                    $this->fecha_inicio,
                    $this->fecha_fin
                ]);
            } elseif ($this->fecha_inicio) {
                $query->whereDate('fecha_vencimiento', '>=', $this->fecha_inicio);
            } elseif ($this->fecha_fin) {
                $query->whereDate('fecha_vencimiento', '<=', $this->fecha_fin);
            }
        } else {

            // 🔴 FILTROS SOLO SI NO HAY RANGO
            if ($this->filtro === 'vencidos') {
                $query->whereDate('fecha_vencimiento', '<', now());
            }

            if ($this->filtro === '7dias') {
                $query->whereBetween('fecha_vencimiento', [
                    now(),
                    now()->addDays(7)
                ]);
            }

            if ($this->filtro === '15dias') {
                $query->whereBetween('fecha_vencimiento', [
                    now(),
                    now()->addDays(15)
                ]);
            }

            if ($this->filtro === '30dias') {
                $query->whereBetween('fecha_vencimiento', [
                    now(),
                    now()->addDays(30)
                ]);
            }
        }

        $inspecciones = $query
            ->orderBy('fecha_vencimiento', 'asc')
            ->paginate(15);

        // 📌 luego agregamos el campo calculado SIN romper paginate
        $inspecciones->getCollection()->transform(function ($item) {

            $dias = Carbon::parse($item->fecha_vencimiento)
                ->diffInDays(now(), false);

            $item->dias = (int) $dias;

            return $item;
        });

        return view('livewire.reporte-inspecciones-vencidas', [
            'inspecciones' => $inspecciones
        ]);
    }*/

    public function exportar()
    {
        return Excel::download(
            new InspeccionesVencidasExport(
                $this->filtro,
                $this->search,
                $this->fecha_inicio,
                $this->fecha_fin
            ),
            'inspecciones_vencidas.xlsx'
        );
    }
}
