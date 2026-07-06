<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable([
    'symbol',
    'price',
])]
class Record extends Model
{
    use SoftDeletes;

    protected $casts = [
        'price' => 'double',
    ];

    /**
     * Get the symbol that owns the record.
     */
    public function symbol(): BelongsTo
    {
        return $this->belongsTo(Symbol::class, 'symbol', 'symbol');
    }

    public function openedPosition()
    {
        return $this->hasOne(Position::class, 'open_record_id');
    }

    public function closedPosition()
    {
        return $this->hasOne(Position::class, 'close_record_id');
    }

    public function liquidatedPosition()
    {
        return $this->hasOne(Position::class, 'liquidated_record_id');
    }
}
