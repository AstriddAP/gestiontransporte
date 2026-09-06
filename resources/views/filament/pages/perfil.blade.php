<x-filament-panels::page>
    <div class="max-w-4xl mx-auto w-full">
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
    </div>

    {{-- Renderiza los Modales Nativos de Filament --}}
    <x-filament-actions::modals />
</x-filament-panels::page>