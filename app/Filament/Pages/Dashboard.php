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

        return ! $user->esConductor() && ! $user->esSistemas();
    }

    public function mount(): void
    {
        $user = auth()->user();

        if ($user?->esConductor()) {
            $this->redirect(\App\Filament\Resources\ConductorViajeResource::getUrl());
            return;
        }

        if ($user?->esSistemas()) {
            $this->redirect(\App\Filament\Resources\UserResource::getUrl());
            return;
        }

        if (empty($this->filters['fecha_desde']) && empty($this->filters['fecha_hasta'])) {
            // Detección inteligente del último mes con actividad operativa
            $viajeQuery = \App\Models\Viaje::query();
            if ($user && !$user->esSistemas() && $user->empresa_id) {
                $viajeQuery->where('empresa_id', $user->empresa_id);
            }
            $ultimoViaje = $viajeQuery->orderBy('fecha_hora_salida', 'desc')->first();
            if ($ultimoViaje && $ultimoViaje->fecha_hora_salida) {
                $fechaRef = \Carbon\Carbon::parse($ultimoViaje->fecha_hora_salida);
                $this->filters['fecha_desde'] = $fechaRef->copy()->startOfMonth()->toDateString();
                $this->filters['fecha_hasta'] = $fechaRef->copy()->endOfMonth()->toDateString();
                $this->filters['periodo_rapido'] = 'mes_activo';
            } else {
                $this->filters['fecha_desde'] = now()->startOfMonth()->toDateString();
                $this->filters['fecha_hasta'] = now()->endOfMonth()->toDateString();
                $this->filters['periodo_rapido'] = 'mes_actual';
            }
        }

        if (method_exists($this, 'getFiltersForm')) {
            $this->getFiltersForm()->fill($this->filters);
        }
    }

    public function filtersForm(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Centro de Control Operativo y Períodos Rápidos')
                    ->description('Filtre el rendimiento en un solo clic con los períodos predefinidos o seleccione un carro y fechas exactas.')
                    ->icon('heroicon-o-funnel')
                    ->collapsible()
                    ->schema([
                        Select::make('periodo_rapido')
                            ->label('Período Rápido')
                            ->placeholder('Personalizado')
                            ->options([
                                'mes_activo' => 'Último Mes Operativo',
                                'mes_actual' => 'Mes Actual',
                                'esta_semana' => 'Semana Actual',
                                'todo' => 'Histórico Completo',
                            ])
                            ->live()
                            ->afterStateUpdated(function ($state, callable $set) {
                                if ($state === 'mes_activo') {
                                    $user = auth()->user();
                                    $viajeQuery = \App\Models\Viaje::query();
                                    if ($user && !$user->esSistemas() && $user->empresa_id) {
                                        $viajeQuery->where('empresa_id', $user->empresa_id);
                                    }
                                    $ult = $viajeQuery->orderBy('fecha_hora_salida', 'desc')->first();
                                    if ($ult && $ult->fecha_hora_salida) {
                                        $f = \Carbon\Carbon::parse($ult->fecha_hora_salida);
                                        $set('fecha_desde', $f->copy()->startOfMonth()->toDateString());
                                        $set('fecha_hasta', $f->copy()->endOfMonth()->toDateString());
                                    }
                                } elseif ($state === 'mes_actual') {
                                    $set('fecha_desde', now()->startOfMonth()->toDateString());
                                    $set('fecha_hasta', now()->endOfMonth()->toDateString());
                                } elseif ($state === 'esta_semana') {
                                    $set('fecha_desde', now()->startOfWeek()->toDateString());
                                    $set('fecha_hasta', now()->endOfWeek()->toDateString());
                                } elseif ($state === 'todo') {
                                    $set('fecha_desde', null);
                                    $set('fecha_hasta', null);
                                }
                            })
                            ->native(false),

                        Select::make('vehiculo_id')
                            ->label('Filtrar por Vehículo')
                            ->placeholder('Todos los vehículos')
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
                            ->native(false)
                            ->displayFormat('d/m/Y'),

                        DatePicker::make('fecha_hasta')
                            ->label('Fecha Hasta')
                            ->native(false)
                            ->displayFormat('d/m/Y'),
                    ])
                    ->columns([
                        'default' => 1,
                        'sm' => 2,
                        'lg' => 4,
                    ]),
            ]);
    }

    public function getWidgets(): array
    {
        if (auth()->user()?->esConductor() || auth()->user()?->esSistemas()) {
            return [];
        }

        return [
            \App\Filament\Widgets\ProduccionInversionOverview::class,
            \App\Filament\Widgets\ProduccionInversionChart::class,
            \App\Filament\Widgets\DesgloseInversionChart::class,
            \App\Filament\Widgets\ResumenSemanasWidget::class,
            \App\Filament\Widgets\ResumenVehiculosTable::class,
        ];
    }

    public function getColumns(): int | string | array
    {
        return 2;
    }
}
