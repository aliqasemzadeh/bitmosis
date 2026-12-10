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
    'trade_amount_in',
    'trade_amount_out',
])]
class Position extends Model
{
    use SoftDeletes;

    public function symbolRelation()
    {
        return $this->belongsTo(Symbol::class, 'symbol', 'symbol');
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

    public function getCurrentNetProfitAttribute(): float
    {
        $profit = $this->current_profit;
        $feePercentage = (float) config('bitmosis.fee_percentage', 0.05);

        return $profit - ($profit * $feePercentage / 100);
    }

    public function getFinalProfitAttribute(): float
    {
        if ($this->status === 'open') {
            return $this->current_net_profit;
        }

        return (float) ($this->net_profit ?? $this->current_net_profit);
    }
}
