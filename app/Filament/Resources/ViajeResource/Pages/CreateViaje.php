<?php

namespace App\Filament\Resources\ViajeResource\Pages;

use App\Filament\Resources\ViajeResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateViaje extends CreateRecord
{
    protected static string $resource = ViajeResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected int $totalViajesCreados = 1;

    protected function handleRecordCreation(array $data): Model
    {
        $fotos = $data['foto_ticket_path'] ?? [];

        if (!is_array($fotos)) {
            $fotos = filled($fotos) ? [$fotos] : [];
        }

        $fotos = array_values(array_filter($fotos));

        // Si no subió fotos, guardar el registro manual único
        if (empty($fotos)) {
            $data['foto_ticket_path'] = null;
            return static::getModel()::create($data);
        }

        // Si subió solo 1 foto
        if (count($fotos) === 1) {
            $foto = $fotos[0];
            $data['foto_ticket_path'] = $foto;

            // Si los campos de fecha o peso están vacíos, intentar extraer por OCR
            if (empty($data['fecha_hora_salida']) || empty($data['peso_neto_kg'])) {
                $ocrService = app(\App\Services\IAOcrService::class);
                $ocrData = $ocrService->extractDataFromTicket($foto);

                if ($ocrData) {
                    $bruto = $ocrData['peso_salida_kg'] ?? null;
                    $tara = $ocrData['peso_ingreso_kg'] ?? null;
                    $neto = 0;

                    if (is_numeric($bruto) && is_numeric($tara)) {
                        $neto = abs(floatval($bruto) - floatval($tara));
                    }

                    if (empty($data['fecha_hora_ingreso'])) {
                        $data['fecha_hora_ingreso'] = $ocrData['fecha_hora_ingreso'] ?? null;
                    }
                    if (empty($data['peso_ingreso_kg'])) {
                        $data['peso_ingreso_kg'] = $tara;
                    }
                    if (empty($data['fecha_hora_salida'])) {
                        $data['fecha_hora_salida'] = $ocrData['fecha_hora_salida'] ?? null;
                    }
                    if (empty($data['peso_salida_kg'])) {
                        $data['peso_salida_kg'] = $bruto;
                    }
                    if (empty($data['peso_neto_kg'])) {
                        $data['peso_neto_kg'] = $neto > 0 ? $neto : null;
                    }
                    if (empty($data['campo_destino'])) {
                        $data['campo_destino'] = $ocrData['observacion'] ?? null;
                    }
                }
            }

            return static::getModel()::create($data);
        }

        // Si subió múltiples fotos (procesamiento por lote con IA para gerente/administrador)
        $ocrService = app(\App\Services\IAOcrService::class);
        $primerViaje = null;
        $creados = 0;

        foreach ($fotos as $foto) {
            $ocrData = $ocrService->extractDataFromTicket($foto);

            $datosViaje = [
                'empresa_id' => $data['empresa_id'] ?? auth()->user()?->empresa_id ?? 1,
                'conductor_id' => $data['conductor_id'] ?? null,
                'foto_ticket_path' => $foto,
                'campo_destino' => $data['campo_destino'] ?? null,
                'fecha_hora_ingreso' => null,
                'peso_ingreso_kg' => null,
                'fecha_hora_salida' => null,
                'peso_salida_kg' => null,
                'peso_neto_kg' => null,
            ];

            if ($ocrData) {
                $bruto = $ocrData['peso_salida_kg'] ?? null;
                $tara = $ocrData['peso_ingreso_kg'] ?? null;
                $neto = 0;

                if (is_numeric($bruto) && is_numeric($tara)) {
                    $neto = abs(floatval($bruto) - floatval($tara));
                }

                $datosViaje['fecha_hora_ingreso'] = $ocrData['fecha_hora_ingreso'] ?? null;
                $datosViaje['peso_ingreso_kg'] = $tara;
                $datosViaje['fecha_hora_salida'] = $ocrData['fecha_hora_salida'] ?? null;
                $datosViaje['peso_salida_kg'] = $bruto;
                $datosViaje['peso_neto_kg'] = $neto > 0 ? $neto : null;
                $datosViaje['campo_destino'] = $ocrData['observacion'] ?? $data['campo_destino'] ?? null;
            }

            $viaje = static::getModel()::create($datosViaje);
            $creados++;

            if (!$primerViaje) {
                $primerViaje = $viaje;
            }
        }

        $this->totalViajesCreados = max(1, $creados);

        return $primerViaje;
    }

    protected function getCreatedNotification(): ?Notification
    {
        $titulo = $this->totalViajesCreados > 1
            ? "¡{$this->totalViajesCreados} viajes registrados con éxito!"
            : '¡Viaje registrado con éxito!';

        $cuerpo = $this->totalViajesCreados > 1
            ? "Se procesaron {$this->totalViajesCreados} tickets mediante IA y se asignaron al conductor seleccionado."
            : 'El viaje ha sido registrado correctamente.';

        return Notification::make()
            ->title($titulo)
            ->body($cuerpo)
            ->success()
            ->duration(6000);
    }
}
