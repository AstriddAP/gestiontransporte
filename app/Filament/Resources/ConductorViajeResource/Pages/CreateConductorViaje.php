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
        $conductorId = $data['conductor_id'] ?? auth()->user()?->conductor?->id;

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

        $primerViaje = null;
        $creados = 0;

        foreach ($fotos as $foto) {
            if (empty($foto)) {
                continue;
            }

            $viaje = static::getModel()::create([
                'conductor_id' => $conductorId,
                'foto_ticket_path' => $foto,
            ]);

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
            ? 'Los tickets fueron guardados y están siendo procesados.'
            : 'El ticket fue guardado y está siendo procesado.';

        return Notification::make()
            ->title($titulo)
            ->body($cuerpo)
            ->success()
            ->duration(6000);
    }
}
