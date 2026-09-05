<?php

namespace App\Filament\Resources\PrecioPetroleoResource\Pages;

use App\Filament\Resources\PrecioPetroleoResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPrecioPetroleos extends ListRecords
{
    protected static string $resource = PrecioPetroleoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
