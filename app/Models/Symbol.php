<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Symbol extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'title',
        'symbol',
        'description',
        'icon',
        'status',
        'options',
    ];

    protected $casts = [
        'options' => 'array',
    ];

    /**
     * Get the records associated with the symbol.
     */
    public function records(): HasMany
    {
        return $this->hasMany(Record::class, 'symbol', 'code');
    }
}
