<?php

namespace App\Services;

class PersentaseService
{
    public static function hitung($realisasi, $target, int $desimal = 2): float
    {
        $target = (float) $target;

        if ($target <= 0) {
            return 0;
        }

        $persentase = ((float) $realisasi / $target) * 100;

        return round(max($persentase, 0), $desimal);
    }
}
