<?php

namespace App\Filament\Resources\CisternaResource\Pages;

use App\Filament\Resources\CisternaResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

class CreateCisterna extends CreateRecord
{
    protected static string $resource = CisternaResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getCancelFormAction(): Action
    {
        return Action::make('cancel')
            ->label('Cancelar')
            ->url($this->getResource()::getUrl('index'))
            ->color('gray');
    }
}
