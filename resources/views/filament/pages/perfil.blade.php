<x-filament-panels::page>
    <div class="max-w-4xl mx-auto space-y-4">
        {{-- OPCIÓN: CAMBIAR CONTRASEÑA --}}
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 p-5 rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 shadow-sm transition hover:shadow-md">
            <div class="flex items-center gap-4">
                <div class="p-3 rounded-lg bg-amber-500/10 text-amber-600 dark:text-amber-400">
                    <x-heroicon-o-key class="w-7 h-7" />
                </div>
                <div>
                    <h2 class="text-base font-bold text-gray-900 dark:text-white">Cambiar Contraseña</h2>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Actualiza la clave de acceso y seguridad de tu cuenta.</p>
                </div>
            </div>
            <div>
                {{ $this->changePasswordAction }}
            </div>
        </div>
    </div>

    {{-- Renderiza los Modales Nativos de Filament --}}
    <x-filament-actions::modals />
</x-filament-panels::page>
