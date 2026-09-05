<?php

namespace App\Filament\Resources\PrecioCartavioResource\Pages;

use App\Filament\Resources\PrecioCartavioResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPrecioCartavios extends ListRecords
{
    protected static string $resource = PrecioCartavioResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
