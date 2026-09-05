<?php

namespace App\Filament\Resources\ConductorViajeResource\Pages;

use App\Filament\Resources\ConductorViajeResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateConductorViaje extends CreateRecord
{
    protected static string $resource = ConductorViajeResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model
    {
        $conductorId = $data['conductor_id'];
        $fotos = $data['foto_ticket_path']; // Esto ahora es un array de rutas

        $primerViaje = null;

        // Si por alguna razón no es array (aunque el field dice multiple), lo forzamos
        if (!is_array($fotos)) {
            $fotos = [$fotos];
        }

        foreach ($fotos as $foto) {
            $viaje = static::getModel()::create([
                'conductor_id' => $conductorId,
                'foto_ticket_path' => $foto,
            ]);

            if (!$primerViaje) {
                $primerViaje = $viaje;
            }
        }

        // Filament requiere devolver una instancia del modelo creado. 
        // Devolvemos el primero para que el flujo interno no falle.
        return $primerViaje;
    }
}
