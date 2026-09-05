<x-filament-panels::page>
    <div class="max-w-4xl mx-auto space-y-4">
        {{-- 1. OPCIÓN: CAMBIAR CONTRASEÑA --}}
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

        {{-- 2. OPCIÓN: PRECIO CARTAVIO (SOLO ADMIN) --}}
        @if($this->isAdmin)
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 p-5 rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 shadow-sm transition hover:shadow-md">
                <div class="flex items-center gap-4">
                    <div class="p-3 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                        <x-heroicon-o-currency-dollar class="w-7 h-7" />
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-gray-900 dark:text-white">Precio Cartavio (Vinaza)</h2>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            @if($this->ultimoCartavio)
                                Tarifa actual: <span class="font-bold text-emerald-600 dark:text-emerald-400">S/ {{ number_format($this->ultimoCartavio->precio_por_tonelada, 2) }} / TN</span> 
                                (Vigente desde {{ \Carbon\Carbon::parse($this->ultimoCartavio->fecha_inicio_vigencia)->format('d/m/Y') }})
                            @else
                                Tarifa por defecto: <span class="font-bold text-gray-700 dark:text-gray-300">S/ 6.04 / TN</span> (No se ha personalizado aún)
                            @endif
                        </p>
                    </div>
                </div>
                <div>
                    {{ $this->editPrecioCartavioAction }}
                </div>
            </div>

            {{-- 3. OPCIÓN: PRECIO PETRÓLEO (SOLO ADMIN) --}}
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 p-5 rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 shadow-sm transition hover:shadow-md">
                <div class="flex items-center gap-4">
                    <div class="p-3 rounded-lg bg-blue-500/10 text-blue-600 dark:text-blue-400">
                        <x-heroicon-o-funnel class="w-7 h-7" />
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-gray-900 dark:text-white">Precio Petróleo (Combustible)</h2>
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            @if($this->ultimoPetroleo)
                                Precio actual: <span class="font-bold text-blue-600 dark:text-blue-400">S/ {{ number_format($this->ultimoPetroleo->precio_por_galon, 2) }} / Galón</span>
                                (Vigente desde {{ \Carbon\Carbon::parse($this->ultimoPetroleo->fecha_inicio_vigencia)->format('d/m/Y') }})
                            @else
                                Precio de referencia: <span class="font-bold text-gray-700 dark:text-gray-300">S/ 15.50 / Galón</span> (No se ha personalizado aún)
                            @endif
                        </p>
                    </div>
                </div>
                <div>
                    {{ $this->editPrecioPetroleoAction }}
                </div>
            </div>
        @endif
    </div>

    {{-- Renderiza los Modales Nativos de Filament --}}
    <x-filament-actions::modals />
</x-filament-panels::page>
