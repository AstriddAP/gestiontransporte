<x-filament-panels::page>
    <div class="max-w-4xl mx-auto w-full space-y-6">
        <x-filament::section
            icon="heroicon-o-key"
            icon-color="primary"
            :header-actions="[
                $this->changePasswordAction,
            ]">
            <x-slot name="heading">
                Cambiar Contraseña
            </x-slot>

            <x-slot name="description">
                Actualiza la clave de acceso y seguridad de tu cuenta.
            </x-slot>
        </x-filament::section>

        @if(auth()->user()?->esGerencia() || auth()->user()?->esSistemas())
            <x-filament::section
                icon="heroicon-o-book-open"
                icon-color="info">
                <x-slot name="heading">
                    Manual de Usuario
                </x-slot>

                <x-slot name="description">
                    Consulta la guía y manual de uso oficial de Flotify para la gestión de flota y operaciones.
                </x-slot>

                <div class="flex flex-wrap items-center gap-3 pt-2">
                    <x-filament::button
                        tag="a"
                        href="{{ \App\Filament\Pages\ManualUsuario::getUrl() }}"
                        icon="heroicon-m-book-open"
                        color="primary">
                        Ver Manual de Usuario
                    </x-filament::button>
                </div>
            </x-filament::section>
        @endif
    </div>

    {{-- Renderiza los Modales Nativos de Filament --}}
    <x-filament-actions::modals />
</x-filament-panels::page>