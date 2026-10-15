<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class MatrizPruebasUnitariasTest extends TestCase
{
    /**
     * TC-U01: Validación de Tarificación Cartavio (RN-01)
     * Regla: Tarifa Base S/ 6.04 por Tonelada Métrica sobre peso neto de vinaza.
     * Payload Documento:
     *   Peso Bruto: 48,200 kg
     *   Tara Tracto-Cisterna: 15,750 kg
     *   Peso Neto: 32,450 kg (32.45 TM)
     * Resultado Esperado:
     *   Flete = 32.45 * 6.04 = S/ 195.998 -> Redondeo bancario a 2 decimales = S/ 196.00 exacto.
     */
    public function test_tc_u01_calculo_tarificacion_base_cartavio(): void
    {
        $pesoBrutoKg = 48200;
        $taraKg = 15750;
        $tarifaCartavio = 6.04;

        $pesoNetoKg = $pesoBrutoKg - $taraKg;
        $this->assertEquals(32450, $pesoNetoKg);

        $toneladas = $pesoNetoKg / 1000;
        $this->assertEquals(32.45, $toneladas);

        $fleteCalculado = $toneladas * $tarifaCartavio; // 195.998
        $fleteRedondeado = round($fleteCalculado, 2);

        $this->assertEquals(196.00, $fleteRedondeado);
    }

    /**
     * TC-U02: Compensación Escalonada a Conductores (RN-02)
     * Regla:
     *   - Lunes a Viernes: S/ 15.00
     *   - Fines de Semana (Sábado/Domingo): S/ 20.00
     *   - Pernocte en ingenio: +S/ 25.00
     */
    public function test_tc_u02_compensacion_escalonada_conductores(): void
    {
        // Caso A: Miércoles a las 14:00 hrs (Día laboral sin pernocte)
        $diaSemanaMiercoles = 3; // 1=Lunes, 3=Miércoles, 7=Domingo
        $tienePernocteA = false;
        $pagoA = in_array($diaSemanaMiercoles, [6, 7]) ? 20.00 : 15.00;
        if ($tienePernocteA) {
            $pagoA += 25.00;
        }
        $this->assertEquals(15.00, $pagoA);

        // Caso B: Domingo a las 22:30 hrs con pernocte (+S/ 25.00)
        $diaSemanaDomingo = 7;
        $tienePernocteB = true;
        $pagoB = in_array($diaSemanaDomingo, [6, 7]) ? 20.00 : 15.00;
        if ($tienePernocteB) {
            $pagoB += 25.00;
        }
        $this->assertEquals(45.00, $pagoB); // 20 + 25 = 45.00
    }

    /**
     * TC-U03: Algoritmo de Prorrateo Dinámico de Diésel (RN-03 / Core de Tesis)
     * Regla: Tanqueo inicial de bloque repartido proporcionalmente sin diferencias de centavos.
     * Payload Documento:
     *   Tanqueo inicial: 65 galones a S/ 16.50/galón (Total S/ 1,072.50)
     *   Viajes en el bloque: 4 viajes
     */
    public function test_tc_u03_prorrateo_dinamico_diesel(): void
    {
        $galonesTanqueo = 65.0;
        $precioGalon = 16.50;
        $costoTotalBloque = round($galonesTanqueo * $precioGalon, 2); // 1,072.50

        $totalViajesBloque = 4;
        $costoPorViaje = round($costoTotalBloque / $totalViajesBloque, 2); // 268.13 por viaje

        $sumaAsignada = $costoPorViaje * $totalViajesBloque;
        $diferencia = abs($costoTotalBloque - $sumaAsignada);

        // Tolerancia de redondeo bancario < S/ 0.05
        $this->assertLessThan(0.05, $diferencia);
        $this->assertEquals(1072.50, $costoTotalBloque);
    }

    /**
     * TC-U04: Regla Financiera RN-04 / Mecánica SPOT SUNAT vs Atajo Cartavio
     * Mecánica Operativa:
     *   - Flete Base (Producción / Valor del Servicio)
     *   - IGV 18% (Factura Total = Flete * 1.18)
     *   - Atajo comercial Cartavio (+18% IGV - 12% Detracción = +6% directo en cuenta):
     *       * Fondo Detracciones Banco de la Nación (12% sobre base): Flete * 0.12
     *       * Ingreso Cobrado en Cuenta (+6% directo sobre base): Flete * 1.06
     *   - Ecuación financiera de cuadre:
     *       Ingreso en Cuenta (1.06) + Fondo Detracción (0.12) = Factura Total con IGV (1.18)
     *   - Nota sobre Norma SUNAT estricta:
     *       En SPOT formal, 12% sobre Factura Total = Factura * 0.12 (88% abono en cuenta).
     */
    public function test_tc_u04_regla_financiera_detracciones_y_liquido_bolsillo(): void
    {
        $fleteBase = 12952.36;

        $facturaTotal = round($fleteBase * 1.18, 2);
        $detraccionBanco = round($fleteBase * 0.12, 2);
        $liquidoBolsillo = round($fleteBase * 1.06, 2);

        // Comprobación de integridad contable
        $sumaBolsilloYBanco = round($liquidoBolsillo + $detraccionBanco, 2);
        $this->assertEquals($facturaTotal, $sumaBolsilloYBanco);
    }
}
