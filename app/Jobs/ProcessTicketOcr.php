<?php

namespace App\Jobs;

use App\Models\Viaje;
use App\Services\IAOcrService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessTicketOcr implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $viaje;
    public bool $deleteWhenMissingModels = true;
    public int $tries = 3;
    public int $backoff = 5;

    public function __construct(Viaje $viaje)
    {
        $this->viaje = $viaje;
    }

    public function handle(IAOcrService $ocrService): void
    {
        if (!$this->viaje->foto_ticket_path) {
            return;
        }

        // Si ya fue procesado y tiene datos calculados (ej. procesado de inmediato al registrarse), evitar doble llamada
        if (!empty($this->viaje->fecha_hora_salida) && !empty($this->viaje->peso_neto_kg)) {
            return;
        }

        $data = $ocrService->extractDataFromTicket($this->viaje->foto_ticket_path);

        if ($data) {
            $conductor = $this->viaje->conductor;
            $user = $conductor?->user;

            // Validar si el ticket pertenece al conductor asignado
            if (!empty($data['chofer']) && !$ocrService->validarCoincidenciaConductor($data['chofer'], $conductor, $user)) {
                $nombreChofer = $data['chofer'];
                \Illuminate\Support\Facades\Log::warning("ProcessTicketOcr: Este ticket no es tuyo, no es procesado. Conductor del viaje ID {$this->viaje->id}: {$conductor?->nombres_apellidos}, Chofer en ticket: {$nombreChofer}");

                $this->viaje->update([
                    'campo_destino' => "⚠️ Ticket de {$nombreChofer} (No es tuyo - No procesado)",
                ]);

                return;
            }

            $bruto = $data['peso_salida_kg'] ?? $this->viaje->peso_salida_kg;
            $tara = $data['peso_ingreso_kg'] ?? $this->viaje->peso_ingreso_kg;
            $neto = 0;
            
            if (is_numeric($bruto) && is_numeric($tara)) {
                $neto = abs(floatval($bruto) - floatval($tara));
            }

            $this->viaje->update([
                'fecha_hora_ingreso' => $data['fecha_hora_ingreso'] ?? $this->viaje->fecha_hora_ingreso,
                'peso_ingreso_kg' => $tara,
                'fecha_hora_salida' => $data['fecha_hora_salida'] ?? $this->viaje->fecha_hora_salida,
                'peso_salida_kg' => $bruto,
                'peso_neto_kg' => $neto > 0 ? $neto : null,
                'campo_destino' => $data['observacion'] ?? $this->viaje->campo_destino,
            ]);
        } else {
            \Illuminate\Support\Facades\Log::warning("ProcessTicketOcr: No se pudieron extraer datos del ticket para el Viaje ID {$this->viaje->id}");
            if ($this->attempts() < $this->tries) {
                throw new \Exception("ProcessTicketOcr falló temporalmente para el Viaje ID {$this->viaje->id}, reintentando en la cola...");
            }
        }
    }
}
