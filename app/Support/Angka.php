<?php

namespace App\Support;

class Angka
{
    /**
     * Memformat angka sesuai standar Indonesia (pemisah ribuan titik, desimal koma).
     */
    public static function format(int|float|string|null $nilai, int $desimal = 0): string
    {
        if ($nilai === null || $nilai === '') {
            return number_format(0, $desimal, ',', '.');
        }

        return number_format((float) $nilai, $desimal, ',', '.');
    }
}
