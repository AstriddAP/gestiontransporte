<?php

namespace App\Filament\Resources\PrecioCartavioResource\Pages;

use App\Filament\Resources\PrecioCartavioResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreatePrecioCartavio extends CreateRecord
{
    protected static string $resource = PrecioCartavioResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
