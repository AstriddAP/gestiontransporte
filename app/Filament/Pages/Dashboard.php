<?php

namespace App\Filament\Pages;

use App\Models\Vehiculo;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;

class Dashboard extends BaseDashboard
{
    use HasFiltersForm;

    protected static ?string $title = 'Panel de Control';

    protected static ?string $navigationLabel = 'Panel de Control';

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        return ! $user->esConductor();
    }

    public function mount(): void
    {
        $user = auth()->user();

        if ($user?->esConductor()) {
            $this->redirect(\App\Filament\Resources\ConductorViajeResource::getUrl());
            return;
        }

        if (empty($this->filters['fecha_desde']) && empty($this->filters['fecha_hasta'])) {
            $this->filters['fecha_desde'] = now()->startOfMonth()->toDateString();
            $this->filters['fecha_hasta'] = now()->endOfMonth()->toDateString();
        }

        if (method_exists($this, 'getFiltersForm')) {
            $this->getFiltersForm()->fill($this->filters);
        }
    }

    public function filtersForm(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Filtros de Control Operativo')
                    ->description('Filtra la producción e inversión por un carro específico o consulta el rendimiento consolidado de toda la flota.')
                    ->icon('heroicon-o-funnel')
                    ->collapsible()
                    ->schema([
                        Select::make('vehiculo_id')
                            ->label('Filtrar por Carro')
                            ->placeholder('Todos los carros (Toda la flota)')
                            ->options(function () {
                                $query = Vehiculo::with('conductor');
                                $user = auth()->user();
                                if ($user && !$user->esSistemas() && $user->empresa_id) {
                                    $query->where('empresa_id', $user->empresa_id);
                                }

                                return $query->get()->mapWithKeys(function (Vehiculo $v) {
                                    $conductorNombre = $v->conductor ? " — {$v->conductor->nombres_apellidos}" : ' — Sin conductor';
                                    return [$v->id => "{$v->placa}{$conductorNombre}"];
                                })->toArray();
                            })
                            ->searchable()
                            ->preload()
                            ->native(false),

                        DatePicker::make('fecha_desde')
                            ->label('Fecha Desde')
                            ->default(fn() => now()->startOfMonth()->toDateString())
                            ->native(false)
                            ->displayFormat('d/m/Y'),

                        DatePicker::make('fecha_hasta')
                            ->label('Fecha Hasta')
                            ->default(fn() => now()->endOfMonth()->toDateString())
                            ->native(false)
                            ->displayFormat('d/m/Y'),
                    ])
                    ->columns([
                        'default' => 1,
                        'md' => 3,
                    ]),
            ]);
    }

    public function getWidgets(): array
    {
        if (auth()->user()?->esConductor()) {
            return [];
        }

        return [
            \App\Filament\Widgets\ProduccionInversionOverview::class,
            \App\Filament\Widgets\ResumenSemanasWidget::class,
            \App\Filament\Widgets\ProduccionInversionChart::class,
            \App\Filament\Widgets\DesgloseInversionChart::class,
            \App\Filament\Widgets\ResumenVehiculosTable::class,
        ];
    }

    public function getColumns(): int | string | array
    {
        return 3;
    }
}
