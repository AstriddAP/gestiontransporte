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
}
