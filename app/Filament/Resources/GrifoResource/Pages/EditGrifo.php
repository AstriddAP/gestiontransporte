<?php

namespace App\Filament\Resources\GrifoResource\Pages;

use App\Filament\Resources\GrifoResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditGrifo extends EditRecord
{
    protected static string $resource = GrifoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()->label('Eliminar'),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
