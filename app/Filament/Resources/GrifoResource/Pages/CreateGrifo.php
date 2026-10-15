<?php

namespace App\Filament\Resources\GrifoResource\Pages;

use App\Filament\Resources\GrifoResource;
use Filament\Resources\Pages\CreateRecord;

class CreateGrifo extends CreateRecord
{
    protected static string $resource = GrifoResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
