<?php

namespace App\Jobs;

use App\Models\Record;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class CheckRecordsSendAlertJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(public string $symbol)
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $record = Record::latest()->first();
        $records = Record::where('symbol', $this->symbol)->latest()->take(60)->get();


        $max = $records->max('price');
        $min = $records->min('price');

        if($record->price < $min) {
            Log::info('Alert: ' . $this->symbol . ' price is below minimum');
        }

        if($record->price > $max) {
            Log::info('Alert: ' . $this->symbol . ' price is above maximum');
        }
    }
}
