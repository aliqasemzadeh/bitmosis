<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Record extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'symbol',
        'price',
    ];

    protected $casts = [
        'price' => 'double',
    ];

    /**
     * Get the symbol that owns the record.
     */
    public function symbol(): BelongsTo
    {
        return $this->belongsTo(Symbol::class, 'symbol', 'code');
    }
}
