<?php

namespace App\Filament\Resources\ConductorResource\Pages;

use App\Filament\Resources\ConductorResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditConductor extends EditRecord
{
    protected static string $resource = ConductorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('eliminar_suave')
                ->label('Eliminar')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('¿Eliminar conductor?')
                ->modalDescription('Este registro pasará al estado inactivo (*) y no se borrará físicamente.')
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
