<?php

namespace App\Filament\Resources\GrifoResource\Pages;

use App\Filament\Resources\GrifoResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListGrifos extends ListRecords
{
    protected static string $resource = GrifoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Nuevo Grifo / Punto'),
        ];
    }
}
