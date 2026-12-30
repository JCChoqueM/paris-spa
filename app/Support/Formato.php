<?php

namespace App\Support;

class Formato
{
    public static function duracion(int|float|null $minutos): string
    {
        $total = max(0, (int) round((float) $minutos));
        if ($total < 60) {
            return $total . ' min';
        }

        $horas = intdiv($total, 60);
        $resto = $total % 60;

        return $resto > 0 ? "{$horas} h {$resto} min" : "{$horas} h";
    }
}
