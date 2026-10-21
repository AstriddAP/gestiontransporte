<x-filament-panels::page>
    <div class="max-w-4xl mx-auto w-full space-y-6">
        <x-filament::section
            icon="heroicon-o-key"
            icon-color="primary"
            :header-actions="[
                $this->changePasswordAction,
            ]">
            <x-slot name="heading">
                Seguridad y Contraseña
            </x-slot>

            <x-slot name="description">
                Actualiza la clave de acceso y seguridad de tu cuenta.
            </x-slot>

            @if(auth()->user()?->password_visible && !str_starts_with(auth()->user()->password_visible, '$2y$'))
                <div class="mt-4 p-4 rounded-xl bg-gray-50 dark:bg-gray-800/60 border border-gray-200 dark:border-gray-700/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 shadow-xs" x-data="{ show: false }">
                    <div class="space-y-1">
                        <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                            Tu contraseña actual guardada:
                        </span>
                        <div class="flex items-center gap-3">
                            <span class="font-mono text-base font-bold text-gray-900 dark:text-white px-2.5 py-1 rounded bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700" x-text="show ? '{{ auth()->user()->password_visible }}' : '••••••••••••'">
                                ••••••••••••
                            </span>
                            <button type="button" @click="show = !show" class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary-600 hover:text-primary-500 dark:text-primary-400 hover:underline cursor-pointer transition">
                                <x-heroicon-m-eye x-show="!show" class="w-4 h-4" />
                                <x-heroicon-m-eye-slash x-show="show" class="w-4 h-4" style="display: none;" />
                                <span x-text="show ? 'Ocultar clave' : 'Ver clave'">Ver clave</span>
                            </button>
                        </div>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 sm:max-w-xs">
                        Esta es la clave para ingresar a Flotify. Puedes cambiarla en cualquier momento con el botón <strong>Cambiar Contraseña</strong>.
                    </p>
                </div>
            @endif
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