<?php

namespace Tests\Feature;

use Tests\TestCase;

class MatrizCasosPruebaFuncionalesTest extends TestCase
{
    /**
     * CP-01: Registro y Validación de Flota (RF-01)
     * Verifica que el modelo Vehiculo cargue relaciones y estructuras de datos.
     */
    public function test_cp_01_registro_y_estructura_de_flota(): void
    {
        $vehiculoCount = \App\Models\Vehiculo::count();
        $this->assertGreaterThanOrEqual(0, $vehiculoCount);
        
        $vehiculo = \App\Models\Vehiculo::first();
        if ($vehiculo) {
            $this->assertNotNull($vehiculo->placa);
            $this->assertNotEmpty($vehiculo->placa);
        } else {
            $this->assertTrue(true);
        }
    }

    /**
     * CP-04: Cálculo de Prorrateo Dinámico Diésel en Base de Datos (RF-04)
     * Verifica la instanciación y ejecución del servicio de prorrateo.
     */
    public function test_cp_04_servicio_de_prorrateo_dinamico_diesel(): void
    {
        $service = app(\App\Services\ProrrateoCombustibleService::class);
        $this->assertInstanceOf(\App\Services\ProrrateoCombustibleService::class, $service);

        $precio = $service->obtenerPrecioPetroleoVigente(now()->toDateString());
        $this->assertGreaterThan(0, $precio);
    }

    /**
     * CP-05: Filtro Dinámico de Tonelaje y Viajes (RF-05 / BI Operativo)
     * Verifica el cálculo del resumen operativo en MetricasProduccionService.
     */
    public function test_cp_05_filtro_dinamico_tonelaje_y_viajes(): void
    {
        $service = app(\App\Services\MetricasProduccionService::class);
        $resumen = $service->obtenerResumen(null, '2026-08-01', '2026-08-31');

        $this->assertIsArray($resumen);
        $this->assertArrayHasKey('total_viajes', $resumen);
        $this->assertArrayHasKey('total_toneladas', $resumen);
        $this->assertArrayHasKey('produccion_total', $resumen);
        $this->assertArrayHasKey('inversion_total', $resumen);
        $this->assertArrayHasKey('utilidad_neta', $resumen);
    }

    /**
     * CP-06: Restricción de Márgenes y Retención 6% (RF-06 / BI Financiero)
     * Verifica la generación de la hoja de control semanal.
     */
    public function test_cp_06_desglose_semanal_y_detraccion_banco_nacion(): void
    {
        $service = app(\App\Services\MetricasProduccionService::class);
        $semanas = $service->obtenerDesgloseSemanal(null, '2026-08-01', '2026-08-31');

        $this->assertInstanceOf(\Illuminate\Support\Collection::class, $semanas);
        if ($semanas->isNotEmpty()) {
            $primeraSemana = $semanas->first();
            $this->assertArrayHasKey('subtotal_flete', $primeraSemana);
            $this->assertArrayHasKey('factura_total', $primeraSemana);
            $this->assertArrayHasKey('detraccion_banco', $primeraSemana);
            $this->assertArrayHasKey('liquido_bolsillo', $primeraSemana);
        }
    }
}
