<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use Filament\Actions;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getCancelFormAction(): Action
    {
        return parent::getCancelFormAction()
            ->url($this->getResource()::getUrl('index'));
    }

    protected function afterSave(): void
    {
        $conductorId = $this->data['conductor_id'] ?? null;
        if ((int) $this->record->rol_id === 3) {
            // Desvincular otros si cambió
            \App\Models\Conductor::where('user_id', $this->record->id)
                ->when($conductorId, fn($q) => $q->where('id', '!=', $conductorId))
                ->update(['user_id' => null]);

            if ($conductorId) {
                \App\Models\Conductor::where('id', $conductorId)->update(['user_id' => $this->record->id]);
            }
        }
    }
}
