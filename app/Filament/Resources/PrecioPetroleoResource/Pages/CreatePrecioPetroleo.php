<?php

namespace App\Filament\Resources\PrecioPetroleoResource\Pages;

use App\Filament\Resources\PrecioPetroleoResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreatePrecioPetroleo extends CreateRecord
{
    protected static string $resource = PrecioPetroleoResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
