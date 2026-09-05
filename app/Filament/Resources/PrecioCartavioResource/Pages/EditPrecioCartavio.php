<?php

namespace App\Filament\Resources\PrecioCartavioResource\Pages;

use App\Filament\Resources\PrecioCartavioResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPrecioCartavio extends EditRecord
{
    protected static string $resource = PrecioCartavioResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
