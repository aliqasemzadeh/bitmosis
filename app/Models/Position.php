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
}
