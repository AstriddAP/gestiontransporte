<?php

namespace App\Filament\Resources\CisternaResource\Pages;

use App\Filament\Resources\CisternaResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateCisterna extends CreateRecord
{
    protected static string $resource = CisternaResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
