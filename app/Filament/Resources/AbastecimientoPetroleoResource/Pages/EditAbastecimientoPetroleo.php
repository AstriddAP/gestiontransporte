<?php

namespace App\Filament\Resources\AbastecimientoPetroleoResource\Pages;

use App\Filament\Resources\AbastecimientoPetroleoResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditAbastecimientoPetroleo extends EditRecord
{
    protected static string $resource = AbastecimientoPetroleoResource::class;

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
