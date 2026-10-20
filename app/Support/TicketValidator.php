<?php

namespace App\Support;

class TicketValidator
{
    /**
     * Valida si el formato de serie de ticket corresponde al estándar esperado (B### o F###).
     */
    public static function validarSerie(?string $serie): bool
    {
        if (!$serie) return false;
        return preg_match('/^[B|F][0-9]{3}$/i', trim($serie)) === 1;
    }

    /**
     * Valida que el monto extraído sea numérico y positivo.
     */
    public static function validarMonto($monto): bool
    {
        return is_numeric($monto) && (float)$monto > 0;
    }
}
