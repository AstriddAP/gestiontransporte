<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getCancelFormAction(): Action
    {
        return parent::getCancelFormAction()
            ->url($this->getResource()::getUrl('index'));
    }

    protected function afterCreate(): void
    {
        $conductorId = $this->data['conductor_id'] ?? null;
        if ((int) $this->record->rol_id === 3 && $conductorId) {
            \App\Models\Conductor::where('id', $conductorId)->update(['user_id' => $this->record->id]);
        }
    }
}
