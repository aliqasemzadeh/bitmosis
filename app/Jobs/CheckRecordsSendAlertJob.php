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
        bcscale(8);

        $record = Record::where('symbol', $this->symbol)->latest()->first();
        $records = Record::where('symbol', $this->symbol)->latest()->take(config('bitmosis.range_checker'))->get();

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

        if(bccomp($record->price, $min) == -1 || abs($record->price - $min) < 0.00000001) {
            SendTelegramMessageJob::dispatch("🟢🟢🟢".PHP_EOL.'Alert: ' . $this->symbol.PHP_EOL . 'Minimum.'.PHP_EOL."Price: ".$record->price, 7689284719);
            Log::info("Alert: " . $this->symbol . PHP_EOL . 'Minimum.' . PHP_EOL . "Price: " . $record->price);
        }


        if(bccomp($record->price,  $max) == 1 || abs($record->price - $max) < 0.00000001) {
            SendTelegramMessageJob::dispatch("🔴🔴🔴".PHP_EOL.'Alert: ' . $this->symbol .PHP_EOL. 'Maximum.'.PHP_EOL."Price: ".$record->price, 7689284719);
            Log::info("Alert: " . $this->symbol . PHP_EOL . 'Maximum.' . PHP_EOL . "Price: " . $record->price);
        }

    }
}
