<?php

namespace App\Jobs;

use App\Models\Viaje;
use App\Services\GeminiOcrService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessTicketOcr implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $viaje;

    public function __construct(Viaje $viaje)
    {
        $this->viaje = $viaje;
    }

    public function handle(GeminiOcrService $ocrService): void
    {
        if (!$this->viaje->foto_ticket_path) {
            return;
        }

        $data = $ocrService->extractDataFromTicket($this->viaje->foto_ticket_path);

        if ($data) {
            $bruto = $data['peso_salida_kg'] ?? $this->viaje->peso_salida_kg;
            $tara = $data['peso_ingreso_kg'] ?? $this->viaje->peso_ingreso_kg;
            $neto = 0;
            
            if (is_numeric($bruto) && is_numeric($tara)) {
                $neto = floatval($bruto) - floatval($tara);
            }

            $this->viaje->update([
                'fecha_hora_ingreso' => $data['fecha_hora_ingreso'] ?? $this->viaje->fecha_hora_ingreso,
                'peso_ingreso_kg' => $tara,
                'fecha_hora_salida' => $data['fecha_hora_salida'] ?? $this->viaje->fecha_hora_salida,
                'peso_salida_kg' => $bruto,
                'peso_neto_kg' => $neto > 0 ? $neto : null,
                'campo_destino' => $data['observacion'] ?? $this->viaje->campo_destino,
            ]);
        }
    }
}
