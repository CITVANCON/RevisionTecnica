<div class="container mx-auto py-12" wire:poll.5s>
    <div class="bg-gray-200 p-8 rounded-xl w-full">
        <div id="printArea">
            <!-- ENCABEZADO -->
            <div class="mb-6 px-2">
                <!-- FILA 1: TÍTULO Y SUBTÍTULO -->
                <div class="mb-5">
                    <h2 class="text-gray-700 font-bold text-2xl">
                        📞 Reporte Detallado de Inspecciones
                    </h2>
                    <p class="text-sm text-gray-500 mt-1">
                        Control de clientes para seguimiento de call center
                    </p>
                </div>
                <!-- FILA 2: FILTROS Y BOTONES -->
                <div class="flex flex-wrap items-center gap-3">
                    <!-- BÚSQUEDA -->
                    <input type="text" wire:model.live="search" placeholder="Buscar placa o cliente..."
                        class="border-gray-300 rounded-lg text-sm focus:ring-indigo-500 focus:border-indigo-500 w-full lg:w-96">
                    <!-- ESTADO -->
                    <select wire:model.live="filtro"
                        class="border-gray-300 rounded-lg text-sm ring-indigo-500 border-indigo-500 bg-white">
                        <option value="7dias">Por vencer 7 días</option>
                        <option value="15dias">Por vencer 15 días</option>
                        <option value="30dias">Por vencer 30 días</option>
                    </select>
                    <!-- RANGO DE FECHAS -->
                    <div class="flex bg-gray-50 border rounded-lg overflow-hidden">
                        <input type="date" wire:model.live="fecha_inicio"
                            class="bg-transparent border-none text-xs focus:ring-0">
                        <span class="flex items-center text-gray-400 px-1">al</span>
                        <input type="date" wire:model.live="fecha_fin"
                            class="bg-transparent border-none text-xs focus:ring-0">
                    </div>
                    <!-- ENVIAR RECORDATORIOS -->
                    <button type="button" wire:click="enviarRecordatorios" wire:loading.attr="disabled"
                        class="bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white px-4 py-2 rounded-lg text-sm transition flex items-center shadow-sm">
                        <i class="fab fa-whatsapp mr-2"></i>
                        <span wire:loading.remove wire:target="enviarRecordatorios">
                            Enviar Recordatorios
                        </span>
                        <span wire:loading wire:target="enviarRecordatorios">
                            Encolando...
                        </span>
                    </button>
                    <!-- EXPORTAR EXCEL -->
                    <button wire:click="exportar"
                        class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg text-sm transition flex items-center">
                        <i class="fas fa-file-excel mr-2"></i>
                        Des. Excel
                    </button>
                </div>
            </div>

            @if ($notificacionFeedback)
                @php
                    $estilosAlerta = match ($notificacionTipo) {
                        'success' => 'bg-emerald-50 border-emerald-300 text-emerald-800',
                        'warning' => 'bg-amber-50 border-amber-300 text-amber-800',
                        'error' => 'bg-red-50 border-red-300 text-red-800',
                        default => 'bg-blue-50 border-blue-300 text-blue-800',
                    };
                @endphp
                <div class="mx-2 mb-4 p-3.5 rounded-lg border text-sm {{ $estilosAlerta }}">
                    {{ $notificacionFeedback }}
                </div>
            @endif

            <!-- TABLA -->
            <div class="px-2">
                @if ($inspecciones->count() > 0)
                    <div class="bg-white rounded-lg shadow-md overflow-hidden border border-gray-100">
                        <div class="overflow-x-auto">
                            <table class="min-w-full table-auto">
                                <thead>
                                    <tr class="bg-gray-100 text-xs text-gray-600 uppercase">
                                        <th class="px-4 py-3 text-left">Item</th>
                                        <th class="px-4 py-3 text-left">Placa</th>
                                        <th class="px-4 py-3 text-left">Atencion</th>
                                        <th class="px-4 py-3 text-left">Cat</th>
                                        <th class="px-4 py-3 text-left">Cliente</th>
                                        <th class="px-4 py-3 text-left">Celular</th>
                                        <th class="px-4 py-3 text-left">Vencimiento</th>
                                        <th class="px-4 py-3 text-left">Días</th>
                                        <th class="px-4 py-3 text-left">WhatsApp</th>
                                    </tr>
                                </thead>
                                <tbody class="text-sm">
                                    @foreach ($inspecciones as $item)
                                        @php
                                            $ultimaNotif = $item->ultimaNotificacionWhatsapp;
                                        @endphp

                                        <tr class="border-b hover:bg-gray-50">
                                            {{-- <td class="px-4 py-2">{{ $loop->iteration }}</td> --}}
                                            <td class="px-4 py-2">{{ $inspecciones->firstItem() + $loop->index }}</td>
                                            <td class="px-4 py-2 font-bold">{{ $item->placa_vehiculo }}</td>
                                            <td class="px-4 py-2">{{ $item->tipo_atencion }}</td>
                                            <td class="px-4 py-2">{{ $item->categoria_vehiculo }}</td>
                                            <td class="px-4 py-2">{{ $item->propietario_nombre }}</td>
                                            <td class="px-4 py-2">{{ $item->propietario_celular }}</td>
                                            <td class="px-4 py-2">
                                                {{ \Carbon\Carbon::parse($item->fecha_vencimiento)->format('d/m/Y') }}
                                            </td>
                                            <td class="px-4 py-2">
                                                @if ($item->dias_restantes === 0)
                                                    <span class="text-amber-600 font-bold">Hoy</span>
                                                @elseif ($item->dias_restantes > 0)
                                                    <span class="text-emerald-700 font-semibold">
                                                        {{ $item->dias_restantes }}
                                                        {{ $item->dias_restantes === 1 ? 'día' : 'días' }}
                                                    </span>
                                                @else
                                                    <span class="text-red-600 font-bold">
                                                        Venció hace {{ abs($item->dias_restantes) }} días
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-2">
                                                @if (!$ultimaNotif)
                                                    <span class="px-2 py-0.5 text-xs rounded bg-gray-100 text-gray-600">
                                                        Sin enviar
                                                    </span>
                                                @elseif ($ultimaNotif->estado === 'enviado')
                                                    <span
                                                        class="px-2 py-0.5 text-xs rounded bg-emerald-100 text-emerald-800 font-semibold"
                                                        title="Enviado el {{ $ultimaNotif->enviado_en?->format('d/m/Y H:i') }}">
                                                        Enviado ({{ $ultimaNotif->enviado_en?->format('d/m H:i') }})
                                                    </span>
                                                @elseif ($ultimaNotif->estado === 'pendiente')
                                                    <span
                                                        class="px-2 py-0.5 text-xs rounded bg-amber-100 text-amber-800 font-semibold">
                                                        En cola...
                                                    </span>
                                                @elseif ($ultimaNotif->estado === 'sin_celular')
                                                    <span class="px-2 py-0.5 text-xs rounded bg-gray-200 text-gray-700">
                                                        Sin celular
                                                    </span>
                                                @else
                                                    <span
                                                        class="px-2 py-0.5 text-xs rounded bg-red-100 text-red-700 font-semibold"
                                                        title="{{ $ultimaNotif->respuesta_api }}">
                                                        Error
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="mt-4">
                        {{ $inspecciones->links() }}
                    </div>
                @else
                    <div class="p-4 text-center bg-gray-100 rounded-lg text-gray-500 italic">
                        No se encontraron inspecciones vencidas.
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
