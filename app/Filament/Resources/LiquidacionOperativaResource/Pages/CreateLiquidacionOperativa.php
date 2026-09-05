<?php

namespace App\Filament\Resources\LiquidacionOperativaResource\Pages;

use App\Filament\Resources\LiquidacionOperativaResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateLiquidacionOperativa extends CreateRecord
{
    protected static string $resource = LiquidacionOperativaResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
