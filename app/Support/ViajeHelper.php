<?php

namespace App\Support;

class ViajeHelper
{
    /**
     * Valida si un viaje se encuentra en un estado modificable.
     */
    public static function esModificable(?string $estado): bool
    {
        return in_array($estado, ['PROGRAMADO', 'PENDIENTE', null], true);
    }

    /**
     * Formatea el tiempo estimado de viaje en horas legibles.
     */
    public static function formatearDuracion(?string $duracion): string
    {
        if (!$duracion) return 'No especificado';
        return $duracion . ' hrs aprox.';
    }
}
