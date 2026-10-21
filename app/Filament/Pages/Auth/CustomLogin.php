<?php

namespace App\Filament\Pages\Auth;

use Filament\Facades\Filament;
use Filament\Forms\Form;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Component;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Notifications\Notification;
use Filament\Pages\Auth\Login as BaseLogin;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use App\Models\User;

class CustomLogin extends BaseLogin
{
    public function form(Form $form): Form
    {
        return $form
            ->schema([
                $this->getNameFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getRememberFormComponent(),
            ])
            ->statePath('data');
    }

    protected function getNameFormComponent(): Component
    {
        return TextInput::make('name')
            ->label('Nombre de usuario')
            ->placeholder('Ingresa tu usuario')
            ->required()
            ->autocomplete()
            ->autofocus()
            ->extraInputAttributes(['tabindex' => 1]);
    }

    protected function getPasswordFormComponent(): Component
    {
        return parent::getPasswordFormComponent()
            ->revealable();
    }

    protected function getCredentialsFromFormData(array $data): array
    {
        return [
            'name' => $data['name'],
            'password' => $data['password'],
        ];
    }

    protected function throwFailureValidationException(): never
    {
        Notification::make()
            ->title('Error al iniciar sesión')
            ->body('El usuario o la contraseña ingresados son incorrectos.')
            ->danger()
            ->duration(5000)
            ->send();

        throw ValidationException::withMessages([
            'data.name' => 'El usuario o la contraseña no coinciden con nuestros registros.',
        ]);
    }

    protected function getRateLimitedNotification(\DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException $exception): ?Notification
    {
        return Notification::make()
            ->id('login_rate_limited')
            ->title('Acceso bloqueado por seguridad')
            ->body("Espera {$exception->secondsUntilAvailable} segundos antes de volver a intentar.")
            ->danger()
            ->duration(3500);
    }

    public function authenticate(): ?LoginResponse
    {
        try {
            $this->rateLimit(5);
        } catch (\DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        $data = $this->form->getState();

        // 1. Verificar si el usuario existe
        $user = User::where('name', $data['name'])->first();

        if (! $user) {
            $this->throwFailureValidationException();
        }

        // 2. Verificar si está inactivo
        if ($user->estado === 'I') {
            Notification::make()
                ->title('Cuenta Inactiva')
                ->body('Tu cuenta se encuentra inactiva. Comunícate con Sistemas.')
                ->warning()
                ->duration(6000)
                ->send();

            throw ValidationException::withMessages([
                'data.name' => 'Tu cuenta se encuentra inactiva.',
            ]);
        }

        // 3. Verificar la contraseña
        $valid = Hash::check($data['password'], $user->password);

        // Auto-recuperación si el usuario fue afectado por el bug de doble hash:
        if (! $valid && !empty($user->password_visible)) {
            if (str_starts_with($user->password_visible, '$2y$') && Hash::check($data['password'], $user->password_visible)) {
                $user->password = $data['password'];
                $user->save();
                $valid = true;
            } elseif ($data['password'] === $user->password_visible) {
                $user->password = $data['password'];
                $user->save();
                $valid = true;
            }
        }

        if (! $valid) {
            $this->throwFailureValidationException();
        }

        // 4. Iniciar sesión
        Filament::auth()->login($user, $data['remember'] ?? false);
        session()->regenerate();

        Notification::make()
            ->title('¡Bienvenido!')
            ->body("Sesión iniciada correctamente como {$user->name}")
            ->success()
            ->duration(3500)
            ->send();

        if ($user->esConductor()) {
            return new class implements LoginResponse {
                public function toResponse($request)
                {
                    return redirect()->to(\App\Filament\Resources\ConductorViajeResource::getUrl());
                }
            };
        }

        if ($user->esSistemas()) {
            return new class implements LoginResponse {
                public function toResponse($request)
                {
                    return redirect()->to(\App\Filament\Resources\UserResource::getUrl());
                }
            };
        }

        return app(LoginResponse::class);
    }
}
