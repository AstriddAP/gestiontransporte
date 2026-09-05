<?php

namespace App\Filament\Resources\AbastecimientoPetroleoResource\Pages;

use App\Filament\Resources\AbastecimientoPetroleoResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListAbastecimientoPetroleos extends ListRecords
{
    protected static string $resource = AbastecimientoPetroleoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
