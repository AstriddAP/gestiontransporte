<?php

namespace App\Filament\Resources\CisternaResource\Pages;

use App\Filament\Resources\CisternaResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditCisterna extends EditRecord
{
    protected static string $resource = CisternaResource::class;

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
