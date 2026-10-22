<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Support\TicketValidator;

class TicketValidationTest extends TestCase
{
    /**
     * Prueba validación de series de comprobante.
     */
    public function test_valida_serie_correcta(): void
    {
        $this->assertTrue(TicketValidator::validarSerie('B001'));
        $this->assertTrue(TicketValidator::validarSerie('F002'));
        $this->assertFalse(TicketValidator::validarSerie('XYZ123'));
    }

    /**
     * Prueba validación de montos positivos.
     */
    public function test_valida_monto_positivo(): void
    {
        $this->assertTrue(TicketValidator::validarMonto('25.50'));
        $this->assertFalse(TicketValidator::validarMonto('-10'));
    }
}
