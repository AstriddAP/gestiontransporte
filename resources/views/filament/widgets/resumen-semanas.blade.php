<div class="col-span-full">
    <x-filament::section>
        <x-slot name="heading">
            <div class="flex items-center gap-3">
                <span class="text-base font-bold text-gray-950 dark:text-white">
                    Hoja de Control Semanal y Liquidación de Facturación
                </span>
                @if($vehiculo)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-800 dark:bg-white/10 dark:text-gray-200">
                        Vehículo {{ $vehiculo->placa }} {{ $vehiculo->conductor ? '• ' . $vehiculo->conductor->nombres_apellidos : '' }}
                    </span>
                @else
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-primary-50 text-primary-700 dark:bg-primary-500/10 dark:text-primary-400">
                        Flota Consolidada
                    </span>
                @endif
            </div>
        </x-slot>

        <x-slot name="description">
            Control cronológico por semanas de operación: Flete base por tonelaje, facturación fiscal (+18% IGV), fondo de detracción bancaria (12%) y recaudación líquida (+6%).
        </x-slot>

        <!-- Pipeline Financiero de 4 Pasos en Grid 4x1 -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
            <!-- Paso 1 -->
            <div style="border-radius: 0.75rem; padding: 1rem; border: 1px solid rgba(156, 163, 175, 0.2); background: rgba(255, 255, 255, 0.02);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                    <span style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #9ca3af;">
                        1. Flete Base
                    </span>
                    <span style="display: inline-block; width: 1.25rem; height: 1.25rem; line-height: 1.25rem; text-align: center; border-radius: 9999px; background: rgba(156, 163, 175, 0.15); font-size: 0.7rem; font-weight: 700;">
                        1
                    </span>
                </div>
                <div style="font-size: 1.4rem; font-weight: 800; color: inherit; letter-spacing: -0.02em;">
                    S/ {{ number_format($totales['subtotal_flete'], 2) }}
                </div>
                <div style="font-size: 0.75rem; color: #9ca3af; margin-top: 0.25rem;">
                    {{ number_format($totales['total_toneladas'], 2) }} TN a S/ {{ number_format($totales['tarifa_cartavio'], 2) }}
                </div>
            </div>

            <!-- Paso 2 -->
            <div style="border-radius: 0.75rem; padding: 1rem; border: 1px solid rgba(245, 158, 11, 0.3); background: rgba(245, 158, 11, 0.04);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                    <span style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #f59e0b;">
                        2. Factura (+18% IGV)
                    </span>
                    <span style="display: inline-block; width: 1.25rem; height: 1.25rem; line-height: 1.25rem; text-align: center; border-radius: 9999px; background: rgba(245, 158, 11, 0.2); color: #f59e0b; font-size: 0.7rem; font-weight: 700;">
                        2
                    </span>
                </div>
                <div style="font-size: 1.4rem; font-weight: 800; color: #f59e0b; letter-spacing: -0.02em;">
                    S/ {{ number_format($totales['factura_total'], 2) }}
                </div>
                <div style="font-size: 0.75rem; color: #d97706; margin-top: 0.25rem;">
                    IGV Facturado: S/ {{ number_format($totales['igv_factura'], 2) }}
                </div>
            </div>

            <!-- Paso 3 -->
            <div style="border-radius: 0.75rem; padding: 1rem; border: 1px solid rgba(59, 130, 246, 0.3); background: rgba(59, 130, 246, 0.04);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                    <span style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #3b82f6;">
                        3. Detracción Banco Nación (12%)
                    </span>
                    <span style="display: inline-block; width: 1.25rem; height: 1.25rem; line-height: 1.25rem; text-align: center; border-radius: 9999px; background: rgba(59, 130, 246, 0.2); color: #3b82f6; font-size: 0.7rem; font-weight: 700;">
                        3
                    </span>
                </div>
                <div style="font-size: 1.4rem; font-weight: 800; color: #3b82f6; letter-spacing: -0.02em;">
                    S/ {{ number_format($totales['detraccion_banco'], 2) }}
                </div>
                <div style="font-size: 0.75rem; color: #60a5fa; margin-top: 0.25rem;">
                    Cuenta BN (Fondos Reservados)
                </div>
            </div>

            <!-- Paso 4 -->
            <div style="border-radius: 0.75rem; padding: 1rem; border: 1px solid rgba(16, 185, 129, 0.3); background: rgba(16, 185, 129, 0.04);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                    <span style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: #10b981;">
                        4. Ingreso Cobrado en Cuenta (+6%)
                    </span>
                    <span style="display: inline-block; width: 1.25rem; height: 1.25rem; line-height: 1.25rem; text-align: center; border-radius: 9999px; background: rgba(16, 185, 129, 0.2); color: #10b981; font-size: 0.7rem; font-weight: 700;">
                        4
                    </span>
                </div>
                <div style="font-size: 1.4rem; font-weight: 800; color: #10b981; letter-spacing: -0.02em;">
                    S/ {{ number_format($totales['liquido_bolsillo'], 2) }}
                </div>
                <div style="font-size: 0.75rem; color: #34d399; margin-top: 0.25rem;">
                    Flete Base + 6% Cobro en Cuenta
                </div>
            </div>
        </div>

        <!-- Tabla Semanal con Bordes y Jerarquía Visual Impecable -->
        <div style="overflow-x: auto; border-radius: 0.5rem; border: 1px solid rgba(156, 163, 175, 0.2);">
            <table style="width: 100%; text-align: left; font-size: 0.8125rem; border-collapse: collapse;">
                <thead style="background: rgba(156, 163, 175, 0.07); border-bottom: 1px solid rgba(156, 163, 175, 0.2); text-transform: uppercase; font-size: 0.7rem; letter-spacing: 0.05em; font-weight: 700;">
                    <tr>
                        <th style="padding: 0.75rem 1rem;">Período Semanal</th>
                        <th style="padding: 0.75rem 0.75rem; text-align: center;">Viajes</th>
                        <th style="padding: 0.75rem 0.75rem; text-align: right;">Total TN</th>
                        <th style="padding: 0.75rem 0.75rem; text-align: right;">Flete Base</th>
                        <th style="padding: 0.75rem 0.75rem; text-align: right; color: #f59e0b;">Factura (+18%)</th>
                        <th style="padding: 0.75rem 0.75rem; text-align: right; color: #3b82f6;">Detracción (12%)</th>
                        <th style="padding: 0.75rem 0.75rem; text-align: right; color: #10b981; font-weight: 800;">Ingreso en Cuenta (+6%)</th>
                        <th style="padding: 0.75rem 0.75rem; text-align: right; color: #f43f5e;">Costos Operativos</th>
                        <th style="padding: 0.75rem 1rem; text-align: right; color: #06b6d4; font-weight: 800;">Utilidad Operativa Líquida</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($semanas as $sem)
                        <tr style="border-bottom: 1px solid rgba(156, 163, 175, 0.1); transition: background-color 0.15s ease;">
                            <td style="padding: 0.75rem 1rem; font-weight: 600;">
                                {{ $sem['semana_label'] }}
                            </td>
                            <td style="padding: 0.75rem 0.75rem; text-align: center;">
                                <span style="display: inline-block; padding: 0.15rem 0.5rem; border-radius: 9999px; font-weight: 700; font-size: 0.75rem; background: rgba(156, 163, 175, 0.15);">
                                    {{ $sem['viajes'] }}
                                </span>
                            </td>
                            <td style="padding: 0.75rem 0.75rem; text-align: right; font-weight: 500;">
                                {{ number_format($sem['toneladas'], 2) }} TN
                            </td>
                            <td style="padding: 0.75rem 0.75rem; text-align: right; font-weight: 600;">
                                S/ {{ number_format($sem['subtotal_flete'], 2) }}
                            </td>
                            <td style="padding: 0.75rem 0.75rem; text-align: right; color: #f59e0b; font-weight: 600;">
                                S/ {{ number_format($sem['factura_total'], 2) }}
                            </td>
                            <td style="padding: 0.75rem 0.75rem; text-align: right; color: #3b82f6; font-weight: 600;">
                                S/ {{ number_format($sem['detraccion_banco'], 2) }}
                            </td>
                            <td style="padding: 0.75rem 0.75rem; text-align: right; color: #10b981; font-weight: 800;">
                                S/ {{ number_format($sem['liquido_bolsillo'], 2) }}
                            </td>
                            <td style="padding: 0.75rem 0.75rem; text-align: right; color: #f43f5e; font-weight: 600;">
                                S/ {{ number_format($sem['inversion_total'], 2) }}
                            </td>
                            <td style="padding: 0.75rem 1rem; text-align: right; font-weight: 800; font-size: 0.875rem; color: {{ $sem['saldo_neto'] >= 0 ? '#10b981' : '#f43f5e' }};">
                                S/ {{ number_format($sem['saldo_neto'], 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" style="padding: 2.5rem 1rem; text-align: center; color: #9ca3af;">
                                No se encontraron registros de viajes en el período seleccionado.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($semanas->isNotEmpty())
                    <tfoot style="background: rgba(156, 163, 175, 0.08); font-weight: 800; border-top: 2px solid rgba(156, 163, 175, 0.25);">
                        <tr>
                            <td style="padding: 0.85rem 1rem; text-transform: uppercase; letter-spacing: 0.05em; font-size: 0.75rem;">
                                TOTAL CONSOLIDADO
                            </td>
                            <td style="padding: 0.85rem 0.75rem; text-align: center; font-size: 0.85rem;">
                                {{ $totales['total_viajes'] }}
                            </td>
                            <td style="padding: 0.85rem 0.75rem; text-align: right; font-size: 0.85rem;">
                                {{ number_format($totales['total_toneladas'], 2) }} TN
                            </td>
                            <td style="padding: 0.85rem 0.75rem; text-align: right; font-size: 0.85rem;">
                                S/ {{ number_format($totales['subtotal_flete'], 2) }}
                            </td>
                            <td style="padding: 0.85rem 0.75rem; text-align: right; color: #f59e0b; font-size: 0.85rem;">
                                S/ {{ number_format($totales['factura_total'], 2) }}
                            </td>
                            <td style="padding: 0.85rem 0.75rem; text-align: right; color: #3b82f6; font-size: 0.85rem;">
                                S/ {{ number_format($totales['detraccion_banco'], 2) }}
                            </td>
                            <td style="padding: 0.85rem 0.75rem; text-align: right; color: #10b981; font-size: 0.95rem;">
                                S/ {{ number_format($totales['liquido_bolsillo'], 2) }}
                            </td>
                            <td style="padding: 0.85rem 0.75rem; text-align: right; color: #f43f5e; font-size: 0.95rem;">
                                S/ {{ number_format($totales['inversion_total'], 2) }}
                            </td>
                            <td style="padding: 0.85rem 1rem; text-align: right; font-size: 1rem; color: {{ $totales['utilidad_neta'] >= 0 ? '#10b981' : '#f43f5e' }};">
                                S/ {{ number_format($totales['utilidad_neta'], 2) }}
                            </td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        <!-- Footer con Aclaración Bancaria / SUNAT -->
        <div style="display: flex; flex-direction: row; justify-content: space-between; align-items: center; margin-top: 1rem; font-size: 0.75rem; color: #9ca3af; gap: 1rem; flex-wrap: wrap;">
            <div>
                <strong>Mecánica Operativa:</strong> La empresa factura formalmente con 18% IGV. El cliente abona en cuenta corriente el Flete Base + 6% líquido, y transfiere el 12% restante a la cuenta de Detracciones del Banco de la Nación.
            </div>
            @if($totales['detraccion_banco'] > 0)
                <div style="padding: 0.25rem 0.75rem; border-radius: 0.375rem; background: rgba(59, 130, 246, 0.1); color: #60a5fa; font-weight: 700; white-space: nowrap; border: 1px solid rgba(59, 130, 246, 0.25);">
                    Acumulado en Banco de la Nación: S/ {{ number_format($totales['detraccion_banco'], 2) }}
                </div>
            @endif
        </div>
    </x-filament::section>
</div>
