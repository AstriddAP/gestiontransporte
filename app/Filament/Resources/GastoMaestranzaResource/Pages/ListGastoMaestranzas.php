<?php

namespace App\Filament\Resources\GastoMaestranzaResource\Pages;

use App\Filament\Resources\GastoMaestranzaResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListGastoMaestranzas extends ListRecords
{
    protected static string $resource = GastoMaestranzaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
