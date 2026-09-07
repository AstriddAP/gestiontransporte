<?php

namespace App\Filament\Resources\GastoMaestranzaResource\Pages;

use App\Filament\Resources\GastoMaestranzaResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditGastoMaestranza extends EditRecord
{
    protected static string $resource = GastoMaestranzaResource::class;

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
}
