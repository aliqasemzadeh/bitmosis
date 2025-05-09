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
        $record = Record::where('symbol', $this->symbol)->latest()->first();
        $records = Record::where('symbol', $this->symbol)->latest()->take(106)->get();

        $max = $records->max('price');
        $min = $records->min('price');


        if(date('i') == 5) {
            SendTelegramMessageJob::dispatch(
                "🈁🈁🈁".PHP_EOL.'Detail: '.PHP_EOL
                . $this->symbol .PHP_EOL
                . 'Price: '.$record->price.PHP_EOL
                . 'Minimum: '.$min.PHP_EOL
                . 'Maximum: '.$max.PHP_EOL
                ,
                7689284719
            );
        }

        Log::debug("Record:", [$record]);


        if($record->price < $min) {
            SendTelegramMessageJob::dispatch("🔴🔴🔴".PHP_EOL.'Alert: ' . $this->symbol.PHP_EOL . 'Minimum.'.PHP_EOL."Price: ".$record->price, 7689284719);
            Log::warning("Alert: " . $this->symbol .PHP_EOL . 'Minimum.'.PHP_EOL."Price: ".$record->price);
        }


        if($record->price > $max) {
            SendTelegramMessageJob::dispatch("🟢🟢🟢".PHP_EOL.'Alert: ' . $this->symbol .PHP_EOL. 'Maximum.'.PHP_EOL."Price: ".$record->price, 7689284719);
            Log::warning("Alert: " . $this->symbol .PHP_EOL . 'Maximum.'.PHP_EOL."Price: ".$record->price);
        }

    }
}
