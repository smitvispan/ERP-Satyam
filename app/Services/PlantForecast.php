<?php

namespace App\Services;

class PlantForecast
{
    /**
     * Estimate today's volume from the five closest historical three-day windows.
     *
     * @param  list<int>  $days  Completed days in chronological order.
     */
    public static function estimate(array $days): ?int
    {
        $n = count($days);
        if ($n < 28 || count(array_filter($days)) < 14) {
            return null;
        }
        $neighbors = [];
        for ($i = 3; $i < $n; $i++) {
            $distance = 0;
            for ($lag = 1; $lag <= 3; $lag++) {
                $distance += abs($days[$n - $lag] - $days[$i - $lag]);
            }
            $neighbors[$i] = $distance;
        }
        asort($neighbors);
        $closest = array_slice($neighbors, 0, 5, true);

        return (int) round(array_sum(array_intersect_key($days, $closest)) / 5);
    }
}
