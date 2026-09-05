<?php

namespace App\Filament\Resources\AbastecimientoPetroleoResource\Pages;

use App\Filament\Resources\AbastecimientoPetroleoResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateAbastecimientoPetroleo extends CreateRecord
{
    protected static string $resource = AbastecimientoPetroleoResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
