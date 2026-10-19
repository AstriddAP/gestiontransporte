<?php

namespace App\Filament\Resources\ConductorViajeResource\Pages;

use App\Filament\Resources\ConductorViajeResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditConductorViaje extends EditRecord
{
    protected static string $resource = ConductorViajeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // No delete action here
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function beforeSave(): void
    {
        $newFoto = $this->data['foto_ticket_path'] ?? null;
        if ($newFoto && $newFoto !== $this->record->foto_ticket_path) {
            $ocrService = app(\App\Services\IAOcrService::class);
            $ocrData = $ocrService->extractDataFromTicket($newFoto);

            if ($ocrData && !empty($ocrData['chofer'])) {
                $user = auth()->user();
                $conductor = $user?->conductor;

                if (!$ocrService->validarCoincidenciaConductor($ocrData['chofer'], $conductor, $user)) {
                    \Filament\Notifications\Notification::make()
                        ->title('Este ticket no es tuyo, no es procesado')
                        ->body("El ticket indica como chofer a: **{$ocrData['chofer']}**. No corresponde a tu usuario ({$user?->getNombreMostrarAttribute()}).")
                        ->danger()
                        ->persistent()
                        ->send();

                    $this->halt();
                }
            }

            if ($ocrData) {
                $bruto = $ocrData['peso_salida_kg'] ?? null;
                $tara = $ocrData['peso_ingreso_kg'] ?? null;
                $neto = 0;

                if (is_numeric($bruto) && is_numeric($tara)) {
                    $neto = abs(floatval($bruto) - floatval($tara));
                }

                $this->data['fecha_hora_ingreso'] = $ocrData['fecha_hora_ingreso'] ?? $this->record->fecha_hora_ingreso;
                $this->data['peso_ingreso_kg'] = $tara ?? $this->record->peso_ingreso_kg;
                $this->data['fecha_hora_salida'] = $ocrData['fecha_hora_salida'] ?? $this->record->fecha_hora_salida;
                $this->data['peso_salida_kg'] = $bruto ?? $this->record->peso_salida_kg;
                $this->data['peso_neto_kg'] = $neto > 0 ? $neto : $this->record->peso_neto_kg;
                $this->data['campo_destino'] = $ocrData['observacion'] ?? $this->record->campo_destino;
            }
        }
    }
}
