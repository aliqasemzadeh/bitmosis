<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Cache;
use App\Models\Record;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable([
    'title',
    'symbol',
    'description',
    'row_number',
    'icon',
    'status',
    'options',
])]
class Symbol extends Model
{
    use SoftDeletes;

    protected $casts = [
        'options' => 'array',
    ];

    /**
     * Get the records associated with the symbol.
     */
    public function records(): HasMany
    {
        return $this->hasMany(Record::class, 'symbol', 'symbol');
    }

    public function latestRecord(): HasOne
    {
        return $this->hasOne(Record::class, 'symbol', 'symbol')->latestOfMany();
    }

    public function positions(): HasMany
    {
        return $this->hasMany(Position::class, 'symbol', 'symbol');
    }

    /**
     * Get the URL for the symbol's icon.
     *
     * @return string
     */
    public function getIconUrlAttribute(): string
    {
        if ($this->icon) {
            return asset('storage/' . $this->icon);
        }

        return asset('images/default-icon.png');
    }

    /**
     * Get the latest record price for this symbol with 1-minute caching.
     * Returns 0 if no record exists.
     *
     * @return float|string
     */
    public function getLatestRecordWithCache()
    {
        $cacheKey = 'symbol_latest_record_' . $this->symbol;

        $result = Cache::remember($cacheKey, 60, function () {
            $record = Record::where('symbol', $this->symbol)
                ->latest()
                ->first();

            return $record ? $record->price : 0;
        });

        // Ensure we always return a scalar value
        if (is_array($result)) {
            return 'N/A'; // or return a default value like 0
        }

        return $result;
    }
}
