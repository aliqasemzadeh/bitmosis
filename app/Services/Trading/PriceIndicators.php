<?php

namespace App\Services\Trading;

class PriceIndicators
{
    /**
     * Exponential moving average of prices ordered oldest → newest.
     * Returns null when there are fewer prices than the period.
     */
    public static function ema(array $pricesOldestFirst, int $period): ?float
    {
        if ($period < 1 || count($pricesOldestFirst) < $period) {
            return null;
        }

        $prices = array_map(static fn ($price) => (float) $price, array_values($pricesOldestFirst));
        $multiplier = 2 / ($period + 1);

        $ema = array_sum(array_slice($prices, 0, $period)) / $period;

        for ($i = $period; $i < count($prices); $i++) {
            $ema = ($prices[$i] * $multiplier) + ($ema * (1 - $multiplier));
        }

        return $ema;
    }
}
