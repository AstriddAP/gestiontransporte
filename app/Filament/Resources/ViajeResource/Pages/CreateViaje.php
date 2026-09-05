<?php

namespace App\Filament\Resources\ViajeResource\Pages;

use App\Filament\Resources\ViajeResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateViaje extends CreateRecord
{
    protected static string $resource = ViajeResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
