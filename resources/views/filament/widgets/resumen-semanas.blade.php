<div class="col-span-full">
    <x-filament::section>
        <x-slot name="heading">
            Hoja de Control Semanal y Facturación
            @if($vehiculo)
                <span class="text-sm font-normal text-gray-500 dark:text-gray-400">
                    — Carro {{ $vehiculo->placa }} {{ $vehiculo->conductor ? '(' . $vehiculo->conductor->nombres_apellidos . ')' : '' }}
                </span>
            @else
                <span class="text-sm font-normal text-gray-500 dark:text-gray-400">
                    — Toda la Flota Consolidada
                </span>
            @endif
        </x-slot>

        <x-slot name="description">
            Suma acumulada por semanas: Flete base, Factura (+18% IGV), Detracción (12% al Banco) y Cobro Líquido (+6% al bolsillo).
        </x-slot>

        <!-- Bloque Explicativo del Flujo Financiero Nativo Filament -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3 mb-5 p-4 rounded-xl bg-gray-50 dark:bg-white/5 border border-gray-200 dark:border-white/10">
            <div>
                <p class="text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400">1. Subtotal Fletes</p>
                <p class="text-lg font-bold text-gray-900 dark:text-white">
                    S/ {{ number_format($totales['subtotal_flete'], 2) }}
                </p>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    {{ number_format($totales['total_toneladas'], 2) }} TN a tarifa S/ {{ number_format($totales['tarifa_cartavio'], 2) }}
                </p>
            </div>

            <div>
                <p class="text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400">2. Factura Total (+18%)</p>
                <p class="text-lg font-bold text-amber-600 dark:text-amber-400">
                    S/ {{ number_format($totales['factura_total'], 2) }}
                </p>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    IGV Facturado: S/ {{ number_format($totales['igv_factura'], 2) }}
                </p>
            </div>

            <div>
                <p class="text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400">3. Detracción (12% Banco)</p>
                <p class="text-lg font-bold text-blue-600 dark:text-blue-400">
                    S/ {{ number_format($totales['detraccion_banco'], 2) }}
                </p>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Retenido en Banco de la Nación (recuperable)
                </p>
            </div>

            <div>
                <p class="text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400">4. Líquido al Bolsillo (+6%)</p>
                <p class="text-lg font-bold text-emerald-600 dark:text-emerald-400">
                    S/ {{ number_format($totales['liquido_bolsillo'], 2) }}
                </p>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Cobro directo (18% IGV - 12% Detracción)
                </p>
            </div>
        </div>

        <!-- Tabla Semanal -->
        <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-white/10">
            <table class="w-full text-left text-sm divide-y divide-gray-200 dark:border-white/10">
                <thead class="bg-gray-100 dark:bg-white/5 text-xs uppercase font-semibold text-gray-700 dark:text-gray-300">
                    <tr>
                        <th class="px-4 py-3">Semana / Periodo</th>
                        <th class="px-3 py-3 text-center">Viajes</th>
                        <th class="px-3 py-3 text-right">TN Total</th>
                        <th class="px-3 py-3 text-right">Flete Base (S/)</th>
                        <th class="px-3 py-3 text-right">Factura (+18%)</th>
                        <th class="px-3 py-3 text-right">Detracción (12% Banco)</th>
                        <th class="px-3 py-3 text-right text-emerald-600 dark:text-emerald-400 font-bold">Líquido (+6% Bolsillo)</th>
                        <th class="px-3 py-3 text-right text-rose-600 dark:text-rose-400">Inversión (Gastos)</th>
                        <th class="px-4 py-3 text-right text-primary-600 dark:text-primary-400 font-bold">Ganancia Neta</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-white/5 bg-white dark:bg-gray-900">
                    @forelse($semanas as $sem)
                        <tr class="hover:bg-gray-50 dark:hover:bg-white/5 transition">
                            <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">
                                {{ $sem['semana_label'] }}
                            </td>
                            <td class="px-3 py-3 text-center text-gray-700 dark:text-gray-300">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-gray-100 dark:bg-white/10">
                                    {{ $sem['viajes'] }}
                                </span>
                            </td>
                            <td class="px-3 py-3 text-right text-gray-700 dark:text-gray-300">
                                {{ number_format($sem['toneladas'], 2) }} TN
                            </td>
                            <td class="px-3 py-3 text-right text-gray-900 dark:text-white font-medium">
                                S/ {{ number_format($sem['subtotal_flete'], 2) }}
                            </td>
                            <td class="px-3 py-3 text-right text-amber-600 dark:text-amber-400">
                                S/ {{ number_format($sem['factura_total'], 2) }}
                            </td>
                            <td class="px-3 py-3 text-right text-blue-600 dark:text-blue-400">
                                S/ {{ number_format($sem['detraccion_banco'], 2) }}
                            </td>
                            <td class="px-3 py-3 text-right text-emerald-600 dark:text-emerald-400 font-bold">
                                S/ {{ number_format($sem['liquido_bolsillo'], 2) }}
                            </td>
                            <td class="px-3 py-3 text-right text-rose-600 dark:text-rose-400 font-medium">
                                S/ {{ number_format($sem['inversion_total'], 2) }}
                            </td>
                            <td class="px-4 py-3 text-right font-bold {{ $sem['saldo_neto'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                S/ {{ number_format($sem['saldo_neto'], 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                No se encontraron viajes registrados en las fechas seleccionadas.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($semanas->isNotEmpty())
                    <tfoot class="bg-gray-100 dark:bg-white/10 font-bold text-gray-900 dark:text-white">
                        <tr>
                            <td class="px-4 py-3 uppercase tracking-wide">
                                TOTAL CONSOLIDADO
                            </td>
                            <td class="px-3 py-3 text-center">
                                {{ $totales['total_viajes'] }}
                            </td>
                            <td class="px-3 py-3 text-right">
                                {{ number_format($totales['total_toneladas'], 2) }} TN
                            </td>
                            <td class="px-3 py-3 text-right">
                                S/ {{ number_format($totales['subtotal_flete'], 2) }}
                            </td>
                            <td class="px-3 py-3 text-right text-amber-600 dark:text-amber-400">
                                S/ {{ number_format($totales['factura_total'], 2) }}
                            </td>
                            <td class="px-3 py-3 text-right text-blue-600 dark:text-blue-400">
                                S/ {{ number_format($totales['detraccion_banco'], 2) }}
                            </td>
                            <td class="px-3 py-3 text-right text-emerald-600 dark:text-emerald-400 font-extrabold text-base">
                                S/ {{ number_format($totales['liquido_bolsillo'], 2) }}
                            </td>
                            <td class="px-3 py-3 text-right text-rose-600 dark:text-rose-400 font-extrabold">
                                S/ {{ number_format($totales['inversion_total'], 2) }}
                            </td>
                            <td class="px-4 py-3 text-right font-extrabold text-base {{ $totales['utilidad_neta'] >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                S/ {{ number_format($totales['utilidad_neta'], 2) }}
                            </td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        <div class="mt-4 flex flex-col md:flex-row items-start md:items-center justify-between text-xs text-gray-500 dark:text-gray-400 gap-2">
            <div>
                <strong>Nota de Cobranza:</strong> La factura formal se emite al 18% de IGV. El cliente abona el flete + 6% directo a cuenta/caja, y el 12% restante se deposita en la cuenta de detracciones del Banco de la Nación para posterior liberación de fondos.
            </div>
            @if($totales['detraccion_banco'] > 0)
                <div class="font-semibold text-blue-600 dark:text-blue-400 whitespace-nowrap">
                    Saldo Acumulado en Banco de la Nación: S/ {{ number_format($totales['detraccion_banco'], 2) }}
                </div>
            @endif
        </div>
    </x-filament::section>
</div>
