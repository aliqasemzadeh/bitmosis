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
        $records = Record::where('symbol', $this->symbol)
            ->latest()
            ->take(config('bitmosis.range_checker') + 1) // We need one extra record to calculate the first change
            ->get()
            ->reverse();

        $max = $records->max('price');
        $min = $records->min('price');



        if($this->symbol == 'BTC') {


        }

        // Get BTC records for RSI calculation


        // Calculate price changes
        $changes = [];
        for ($i = 1; $i < $records->count(); $i++) {
            $changes[] = $records[$i]->price - $records[$i-1]->price;
        }

        // Calculate gains and losses
        $gains = [];
        $losses = [];
        foreach ($changes as $change) {
            if ($change >= 0) {
                $gains[] = $change;
                $losses[] = 0;
            } else {
                $gains[] = 0;
                $losses[] = abs($change);
            }
        }

        // Calculate average gain and average loss
        $avgGain = array_sum(array_slice($gains, 0, config('bitmosis.range_checker'))) / config('bitmosis.range_checker');
        $avgLoss = array_sum(array_slice($losses, 0, config('bitmosis.range_checker'))) / config('bitmosis.range_checker');

        // Calculate RS and RSI
        if ($avgLoss == 0) {
            $rsi = 100;
        } else {
            $rs = $avgGain / $avgLoss;
            $rsi = 100 - (100 / (1 + $rs));
        }

        //if(bccomp($record->price, $min) == -1 || abs($record->price - $min) < 0.00000001) {
            if($rsi > 70) {
                SendTelegramMessageJob::dispatch("🟢🟢🟢".PHP_EOL.
                    'Alert: ' . $this->symbol.PHP_EOL .
                    'Buy.'.PHP_EOL.
                    "Price: ".$record->price.PHP_EOL.
                    "RSI:".$rsi, 7689284719);
                Log::info("Alert: " . $this->symbol . PHP_EOL . 'Buy' . PHP_EOL . "Price: " . $record->price);
            }

        //}


        //if(bccomp($record->price,  $max) == 1 || abs($record->price - $max) < 0.00000001) {
            if($rsi < 30) {
                SendTelegramMessageJob::dispatch("🔴🔴🔴".PHP_EOL.
                    'Alert: ' . $this->symbol.PHP_EOL .
                    'Sale.'.PHP_EOL.
                    "Price: ".$record->price.PHP_EOL.
                    "RSI:".$rsi, 7689284719);
                //Log::info("Alert: " . $this->symbol . PHP_EOL . 'Sale' . PHP_EOL . "Price: " . $record->price);
            }
        //}

        if(date('i') == 5) {
            SendTelegramMessageJob::dispatch(
                "🈁🈁🈁".PHP_EOL.'Detail: '.PHP_EOL
                . $this->symbol .PHP_EOL
                . 'Price: '.$record->price.PHP_EOL
                . 'RSI: '.$rsi.PHP_EOL
                . 'Minimum: '.$min.PHP_EOL
                . 'Maximum: '.$max.PHP_EOL
                ,
                7689284719
            );
        }

    }
}
