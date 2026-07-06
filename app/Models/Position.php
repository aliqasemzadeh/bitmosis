<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Position extends Model
{

    protected $fillable = [
        'symbol',
        'status',
        'open_record_id',
        'close_record_id',
        'liquidated_record_id',
        'profit',
    ];

    public function symbol()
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
        return $this->symbol()->first()?->getLatestRecordWithCache() ?? 0;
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
}
