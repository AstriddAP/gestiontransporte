<?php

namespace App\Filament\Resources\LiquidacionOperativaResource\Pages;

use App\Filament\Resources\LiquidacionOperativaResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditLiquidacionOperativa extends EditRecord
{
    protected static string $resource = LiquidacionOperativaResource::class;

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
