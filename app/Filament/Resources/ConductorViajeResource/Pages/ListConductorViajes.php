<?php

namespace App\Filament\Resources\ConductorViajeResource\Pages;

use App\Filament\Resources\ConductorViajeResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListConductorViajes extends ListRecords
{
    protected static string $resource = ConductorViajeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
