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
            Actions\Action::make('eliminar_suave')
                ->label('Eliminar')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->requiresConfirmation()
                ->action(function () {
                    $this->record->update(['estado' => '*']);
                    $this->redirect($this->getResource()::getUrl('index'));
                }),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getCancelFormAction(): \Filament\Actions\Action
    {
        return \Filament\Actions\Action::make('cancel')
            ->label('Cancelar')
            ->url($this->getResource()::getUrl('index'))
            ->color('gray');
    }
}
