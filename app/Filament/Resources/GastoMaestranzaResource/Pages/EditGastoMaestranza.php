<?php

namespace App\Filament\Resources\GastoMaestranzaResource\Pages;

use App\Filament\Resources\GastoMaestranzaResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditGastoMaestranza extends EditRecord
{
    protected static string $resource = GastoMaestranzaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
