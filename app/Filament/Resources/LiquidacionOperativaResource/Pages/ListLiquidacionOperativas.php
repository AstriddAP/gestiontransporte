<?php

namespace App\Filament\Resources\LiquidacionOperativaResource\Pages;

use App\Filament\Resources\LiquidacionOperativaResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListLiquidacionOperativas extends ListRecords
{
    protected static string $resource = LiquidacionOperativaResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
