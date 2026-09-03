<?php

namespace App\Filament\Resources\CisternaResource\Pages;

use App\Filament\Resources\CisternaResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCisternas extends ListRecords
{
    protected static string $resource = CisternaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
