<?php

namespace App\Filament\Resources\PrecioPetroleoResource\Pages;

use App\Filament\Resources\PrecioPetroleoResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPrecioPetroleo extends EditRecord
{
    protected static string $resource = PrecioPetroleoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
