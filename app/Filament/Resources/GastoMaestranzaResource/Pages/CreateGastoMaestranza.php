<?php

namespace App\Filament\Resources\GastoMaestranzaResource\Pages;

use App\Filament\Resources\GastoMaestranzaResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateGastoMaestranza extends CreateRecord
{
    protected static string $resource = GastoMaestranzaResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
