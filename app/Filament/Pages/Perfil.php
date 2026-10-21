<?php

namespace App\Filament\Pages;

use App\Models\PrecioCartavio;
use App\Models\PrecioPetroleo;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Hash;

class Perfil extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-user-circle';

    protected static ?string $navigationLabel = 'Mi Perfil';

    protected static ?string $title = 'Mi Perfil';

    protected static ?string $slug = 'perfil';

    protected static string $view = 'filament.pages.perfil';

    public static function canAccess(): bool
    {
        return auth()->check();
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public function getIsAdminProperty(): bool
    {
        return ! (auth()->user()?->esConductor() ?? false);
    }

    public function changePasswordAction(): Action
    {
        return Action::make('changePassword')
            ->label('Cambiar Contraseña')
            ->icon('heroicon-m-key')
            ->button()
            ->color('primary')
            ->modalHeading('Actualizar Contraseña')
            ->modalDescription('Ingresa tu contraseña actual y define tu nueva clave de acceso.')
            ->modalSubmitActionLabel('Guardar Contraseña')
            ->modalWidth('md')
            ->form([
                Forms\Components\TextInput::make('current_password')
                    ->label('Contraseña Actual')
                    ->password()
                    ->revealable()
                    ->required()
                    ->rules([
                        fn (): \Closure => function (string $attribute, $value, \Closure $fail) {
                            $user = auth()->user();
                            if (! $user) {
                                return;
                            }
                            $valid = Hash::check($value, $user->password);
                            if (! $valid && !empty($user->password_visible)) {
                                if (str_starts_with($user->password_visible, '$2y$') && Hash::check($value, $user->password_visible)) {
                                    $valid = true;
                                } elseif ($value === $user->password_visible) {
                                    $valid = true;
                                }
                            }
                            if (! $valid) {
                                $fail('La contraseña actual ingresada no coincide.');
                            }
                        },
                    ]),
                Forms\Components\TextInput::make('new_password')
                    ->label('Nueva Contraseña')
                    ->password()
                    ->revealable()
                    ->required()
                    ->minLength(6)
                    ->same('new_password_confirmation')
                    ->helperText('Puedes hacer clic en el ojo para verificar lo que escribes.'),
                Forms\Components\TextInput::make('new_password_confirmation')
                    ->label('Confirmar Nueva Contraseña')
                    ->password()
                    ->revealable()
                    ->required(),
            ])
            ->action(function (array $data) {
                $user = auth()->user();
                $user->password = $data['new_password'];
                $user->password_visible = $data['new_password'];
                $user->save();

                Notification::make()
                    ->title('Contraseña actualizada exitosamente')
                    ->body('Tu nueva clave ha sido guardada y está lista para iniciar sesión.')
                    ->success()
                    ->send();
            });
    }

    public function editPrecioCartavioAction(): Action
    {
        return Action::make('editPrecioCartavio')
            ->label('Editar Precio Cartavio')
            ->icon('heroicon-m-pencil-square')
            ->button()
            ->color('warning')
            ->modalHeading('Configurar Precio Cartavio (Vinaza)')
            ->modalDescription('Registra la tarifa por Tonelada para el cálculo de liquidaciones.')
            ->modalSubmitActionLabel('Guardar Precio')
            ->modalWidth('md')
            ->fillForm(function () {
                $ultimo = PrecioCartavio::whereNull('fecha_fin_vigencia')
                    ->latest('fecha_inicio_vigencia')
                    ->first();

                return [
                    'precio_por_tonelada' => $ultimo ? $ultimo->precio_por_tonelada : 6.04,
                    'fecha_inicio_vigencia' => now()->format('Y-m-d'),
                ];
            })
            ->form([
                Forms\Components\TextInput::make('precio_por_tonelada')
                    ->label('Precio por Tonelada (S/)')
                    ->numeric()
                    ->prefix('S/')
                    ->required(),
                Forms\Components\DatePicker::make('fecha_inicio_vigencia')
                    ->label('Fecha Inicio de Vigencia')
                    ->default(now())
                    ->required(),
            ])
            ->action(function (array $data) {
                $ultimo = PrecioCartavio::whereNull('fecha_fin_vigencia')
                    ->latest('fecha_inicio_vigencia')
                    ->first();

                if ($ultimo) {
                    $ultimo->update([
                        'fecha_fin_vigencia' => now()->subDay()->format('Y-m-d'),
                    ]);
                }

                PrecioCartavio::create([
                    'precio_por_tonelada' => $data['precio_por_tonelada'],
                    'fecha_inicio_vigencia' => $data['fecha_inicio_vigencia'],
                    'fecha_fin_vigencia' => null,
                ]);

                Notification::make()
                    ->title('Precio Cartavio Guardado')
                    ->body("Tarifa actualizada a S/ " . number_format($data['precio_por_tonelada'], 2) . " / TN")
                    ->success()
                    ->send();
            });
    }

    public function editPrecioPetroleoAction(): Action
    {
        return Action::make('editPrecioPetroleo')
            ->label('Editar Precio Petróleo')
            ->icon('heroicon-m-pencil-square')
            ->button()
            ->color('warning')
            ->modalHeading('Configurar Precio Petróleo (Combustible)')
            ->modalDescription('Registra el precio por Galón de Petróleo de referencia.')
            ->modalSubmitActionLabel('Guardar Precio')
            ->modalWidth('md')
            ->fillForm(function () {
                $empresaId = auth()->user()?->empresa_id;
                $ultimo = PrecioPetroleo::whereNull('fecha_fin_vigencia')
                    ->when($empresaId, fn($q) => $q->where('empresa_id', $empresaId))
                    ->latest('fecha_inicio_vigencia')
                    ->first();

                return [
                    'precio_por_galon' => $ultimo ? $ultimo->precio_por_galon : 15.50,
                    'fecha_inicio_vigencia' => now()->format('Y-m-d'),
                ];
            })
            ->form([
                Forms\Components\TextInput::make('precio_por_galon')
                    ->label('Precio por Galón (S/)')
                    ->numeric()
                    ->prefix('S/')
                    ->required(),
                Forms\Components\DatePicker::make('fecha_inicio_vigencia')
                    ->label('Fecha Inicio de Vigencia')
                    ->default(now())
                    ->required(),
            ])
            ->action(function (array $data) {
                $empresaId = auth()->user()?->empresa_id ?? 1;
                $ultimo = PrecioPetroleo::whereNull('fecha_fin_vigencia')
                    ->where('empresa_id', $empresaId)
                    ->latest('fecha_inicio_vigencia')
                    ->first();

                if ($ultimo) {
                    $ultimo->update([
                        'fecha_fin_vigencia' => now()->subDay()->format('Y-m-d'),
                    ]);
                }

                PrecioPetroleo::create([
                    'empresa_id' => $empresaId,
                    'precio_por_galon' => $data['precio_por_galon'],
                    'fecha_inicio_vigencia' => $data['fecha_inicio_vigencia'],
                    'fecha_fin_vigencia' => null,
                ]);

                Notification::make()
                    ->title('Precio Petróleo Guardado')
                    ->body("Tarifa actualizada a S/ " . number_format($data['precio_por_galon'], 2) . " / Galón")
                    ->success()
                    ->send();
            });
    }

    public function getUltimoCartavioProperty(): ?PrecioCartavio
    {
        return PrecioCartavio::whereNull('fecha_fin_vigencia')
            ->latest('fecha_inicio_vigencia')
            ->first();
    }

    public function getUltimoPetroleoProperty(): ?PrecioPetroleo
    {
        $empresaId = auth()->user()?->empresa_id;

        return PrecioPetroleo::whereNull('fecha_fin_vigencia')
            ->when($empresaId, fn($q) => $q->where('empresa_id', $empresaId))
            ->latest('fecha_inicio_vigencia')
            ->first();
    }
}
