<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'symbol',
    'status',
    'open_record_id',
    'close_record_id',
    'liquidated_record_id',
    'profit',
    'net_profit',
    'trailing_stop_price',
    'buy_tx_hash',
    'sell_tx_hash',
    'buy_amount_in',
    'buy_amount_out',
    'sell_amount_in',
    'sell_amount_out',
])]
class Position extends Model
{
    use SoftDeletes;

    public function symbolRelation()
    {
        return $this->belongsTo(Symbol::class, 'symbol', 'symbol');
    }

    /**
     * Format a raw on-chain amount for panel display.
     */
    public function formatTradeAmount(?string $amount, int $decimals): string
    {
        if ($amount === null || $amount === '') {
            return '—';
        }

        $value = bcdiv($amount, bcpow('10', (string) $decimals, 0), $decimals);

        return rtrim(rtrim($value, '0'), '.') ?: '0';
    }

    public function getBuyUsdcAttribute(): string
    {
        return $this->formatTradeAmount($this->buy_amount_in, 6);
    }

    public function getBuyBtcAttribute(): string
    {
        return $this->formatTradeAmount($this->buy_amount_out, 8);
    }

    public function getSellBtcAttribute(): string
    {
        return $this->formatTradeAmount($this->sell_amount_in, 8);
    }

    public function getSellUsdcAttribute(): string
    {
        return $this->formatTradeAmount($this->sell_amount_out, 6);
    }

    public function openRecord()
    {
        return $this->belongsTo(Record::class, 'open_record_id');
    }

    public function closeRecord()
    {
        return $this->belongsTo(Record::class, 'close_record_id');
    }

    public function liquidatedRecord()
    {
        return $this->belongsTo(Record::class, 'liquidated_record_id');
    }

    public function getCurrentPriceAttribute()
    {
        return $this->symbolRelation?->getLatestRecordWithCache() ?? 0;
    }

    public function getCurrentProfitAttribute()
    {
        if ($this->status !== 'open') {
            return $this->profit;
        }

        $openPrice = $this->openRecord?->price ?? 0;
        $currentPrice = $this->current_price;

        if ($openPrice <= 0) {
            return 0;
        }

        return (($currentPrice - $openPrice) / $openPrice) * 100;
    }

    /**
     * Per-side trading fee (%). Buy and sell each pay this once.
     */
    public static function feePercentagePerSide(): float
    {
        return (float) config('bitmosis.fee_percentage', 0.05);
    }

    /**
     * Round-trip fee impact on profit percentage (entry + exit).
     */
    public static function roundTripFeePercentage(): float
    {
        return static::feePercentagePerSide() * 2;
    }

    /**
     * Convert gross price-move % into net profit % after round-trip fees.
     */
    public static function netProfitFromGross(float $grossProfitPct): float
    {
        return $grossProfitPct - static::roundTripFeePercentage();
    }

    public function getCurrentNetProfitAttribute(): float
    {
        return static::netProfitFromGross((float) $this->current_profit);
    }

    public function getFinalProfitAttribute(): float
    {
        if ($this->status === 'open') {
            return $this->current_net_profit;
        }

        return (float) ($this->net_profit ?? $this->current_net_profit);
    }
}
