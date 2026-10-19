<?php

namespace App\Filament\Resources\ConductorViajeResource\Pages;

use App\Filament\Resources\ConductorViajeResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateConductorViaje extends CreateRecord
{
    protected static string $resource = ConductorViajeResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected int $totalViajesCreados = 1;

    protected function onValidationError(\Illuminate\Validation\ValidationException $exception): void
    {
        \Illuminate\Support\Facades\Log::error('Validation error en registro de viaje: ', $exception->errors());

        $primerError = collect($exception->errors())->flatten()->first();

        Notification::make()
            ->title('No se pudo registrar el viaje')
            ->body($primerError ?: 'Por favor revisa que las fotos sean válidas.')
            ->danger()
            ->duration(10000)
            ->send();

        parent::onValidationError($exception);
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (empty($data['conductor_id'])) {
            $data['conductor_id'] = auth()->user()?->conductor?->id;
        }

        return $data;
    }

    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model
    {
        $user = auth()->user();
        $conductor = $user?->conductor;
        $conductorId = $data['conductor_id'] ?? $conductor?->id;

        if (!$conductorId) {
            Notification::make()
                ->title('No se pudo guardar el viaje')
                ->body('No se encontró la ficha de conductor vinculada a tu cuenta. Contacta al administrador.')
                ->danger()
                ->send();

            $this->halt();
        }

        $fotos = $data['foto_ticket_path'] ?? [];

        if (!is_array($fotos)) {
            $fotos = filled($fotos) ? [$fotos] : [];
        }

        $fotos = array_filter($fotos);

        if (empty($fotos)) {
            Notification::make()
                ->title('Foto requerida')
                ->body('Por favor, selecciona o toma la foto del ticket antes de guardar.')
                ->warning()
                ->send();

            $this->halt();
        }

        $ocrService = app(\App\Services\IAOcrService::class);
        $primerViaje = null;
        $creados = 0;
        $rechazados = [];

        foreach ($fotos as $foto) {
            if (empty($foto)) {
                continue;
            }

            // Extraer datos del ticket vía IA
            $ocrData = $ocrService->extractDataFromTicket($foto);

            // Validar si el ticket pertenece al conductor
            if ($ocrData && !empty($ocrData['chofer'])) {
                if (!$ocrService->validarCoincidenciaConductor($ocrData['chofer'], $conductor, $user)) {
                    $rechazados[] = $ocrData['chofer'];

                    // Eliminar el archivo físico que no pertenece al usuario
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($foto);
                    continue;
                }
            }

            $datosViaje = [
                'conductor_id' => $conductorId,
                'foto_ticket_path' => $foto,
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
                $datosViaje['campo_destino'] = $ocrData['observacion'] ?? null;
            }

            $viaje = static::getModel()::create($datosViaje);
            $creados++;

            if (!$primerViaje) {
                $primerViaje = $viaje;
            }
        }

        // Si hubo tickets rechazados por no coincidir el nombre
        if (!empty($rechazados)) {
            $nombresRechazados = implode(', ', array_unique($rechazados));

            if ($creados === 0) {
                Notification::make()
                    ->title('Este ticket no es tuyo, no es procesado')
                    ->body("El ticket indica como chofer a: **{$nombresRechazados}**. No corresponde a tu usuario ({$user?->getNombreMostrarAttribute()}).")
                    ->danger()
                    ->persistent()
                    ->send();

                $this->halt();
            } else {
                Notification::make()
                    ->title('Atención: Algunos tickets no fueron procesados')
                    ->body("Se registraron {$creados} viaje(s), pero se descartaron tickets pertenecientes a: **{$nombresRechazados}** porque no corresponden a tu usuario.")
                    ->warning()
                    ->duration(12000)
                    ->send();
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
            ? 'Los tickets válidos fueron procesados y guardados.'
            : 'El ticket fue procesado y guardado con éxito.';

        return Notification::make()
            ->title($titulo)
            ->body($cuerpo)
            ->success()
            ->duration(6000);
    }
}
