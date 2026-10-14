<?php

namespace App\Filament\Resources\GastoMaestranzaResource\Pages;

use App\Filament\Resources\GastoMaestranzaResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateGastoMaestranza extends CreateRecord
{
    protected static string $resource = GastoMaestranzaResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model
    {
        $items = $data['items_gastos'] ?? [];
        $empresaId = $data['empresa_id'] ?? auth()->user()?->empresa_id ?? 1;
        $vehiculoId = $data['vehiculo_id'];
        $fechaGasto = $data['fecha_gasto'];

        $primerGasto = null;

        // Si por alguna razón no viene como array repetible, lo tratamos como registro único
        if (empty($items)) {
            return static::getModel()::create([
                'empresa_id' => $empresaId,
                'vehiculo_id' => $vehiculoId,
                'fecha_gasto' => $fechaGasto,
                'categoria' => $data['categoria'] ?? null,
                'costo' => $data['costo'] ?? 0,
                'descripcion' => !empty($data['descripcion']) ? $data['descripcion'] : null,
            ]);
        }

        foreach ($items as $item) {
            $gasto = static::getModel()::create([
                'empresa_id' => $empresaId,
                'vehiculo_id' => $vehiculoId,
                'fecha_gasto' => $fechaGasto,
                'categoria' => $item['categoria'],
                'costo' => $item['costo'],
                'descripcion' => !empty($item['descripcion']) ? $item['descripcion'] : null,
            ]);

            if (!$primerGasto) {
                $primerGasto = $gasto;
            }
        }

        return $primerGasto;
    }
}
