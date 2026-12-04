<?php

namespace App\Support;

use NumberFormatter;

class MontoEnLetras
{
    public static function convertir(float $monto): string
    {
        $totalCentavos = (int) round($monto * 100);
        $lempiras = intdiv($totalCentavos, 100);
        $centavos = $totalCentavos % 100;

        $texto = self::enPalabras($lempiras) . ($lempiras === 1 ? ' LEMPIRA' : ' LEMPIRAS');

        if ($centavos === 0) {
            return $texto . ($lempiras === 1 ? ' EXACTO' : ' EXACTOS');
        }

        return $texto . ' CON ' . self::enPalabras($centavos) . ($centavos === 1 ? ' CENTAVO' : ' CENTAVOS');
    }

    private static function enPalabras(int $numero): string
    {
        $letras = (new NumberFormatter('es', NumberFormatter::SPELLOUT))->format($numero);

        $letras = preg_replace('/veintiuno$/', 'veintiún', $letras);
        $letras = preg_replace('/uno$/', 'un', $letras);

        return mb_strtoupper($letras);
    }
}