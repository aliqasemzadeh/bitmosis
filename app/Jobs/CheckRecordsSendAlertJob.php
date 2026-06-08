<?php

namespace App\Jobs;

use App\Jobs\SendNotificationJob;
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

        $maxRecords = config('bitmosis.range_checker');

        $records = Record::where('symbol', $this->symbol)
            ->latest()
            ->take($maxRecords)
            ->get();

        $max = $records->max('price');
        $min = $records->min('price');

        // Trend detection for the last 15 minutes
        $recentRecords = $records->take(15);
        $isDescending = false;
        $isAscending = false;

        if ($recentRecords->count() >= 15) {
            $latestPrice = $recentRecords->first()->price;
            $oldestPrice = $recentRecords->last()->price;
            $recentMax = $recentRecords->max('price');
            $recentMin = $recentRecords->min('price');

            // Descending: current is min of last 15m and lower than 15m ago
            if (bccomp($latestPrice, $recentMin) <= 0 && bccomp($latestPrice, $oldestPrice) == -1) {
                $isDescending = true;
            }

            // Ascending: current is max of last 15m and higher than 15m ago
            if (bccomp($latestPrice, $recentMax) >= 0 && bccomp($latestPrice, $oldestPrice) == 1) {
                $isAscending = true;
            }
        }

        // Format values: remove all decimals
        $formattedPrice = number_format((float)$record->price, 0, '.', '');

        if ($isDescending && (bccomp($record->price, $min) == -1 || abs($record->price - $min) < ($record->price * 0.0000001))) {
            SendNotificationJob::dispatch(__('bitmosis.alert') . ': ' . $this->symbol . PHP_EOL .
                __('bitmosis.min_price') . PHP_EOL .
                __('bitmosis.price') . ": " . $formattedPrice . PHP_EOL .
                __('bitmosis.buy'));
            Log::info("Alert: " . $this->symbol . PHP_EOL . 'Minimum Price Reached' . PHP_EOL . "Price: " . $record->price);
        }

        if ($isAscending && (bccomp($record->price, $max) == 1 || abs($record->price - $max) < ($record->price * 0.0000001))) {
            SendNotificationJob::dispatch(__('bitmosis.alert') . ': ' . $this->symbol . PHP_EOL .
                __('bitmosis.max_price') . PHP_EOL .
                __('bitmosis.price') . ": " . $formattedPrice . PHP_EOL .
                __('bitmosis.sell'));
            Log::info("Alert: " . $this->symbol . PHP_EOL . 'Maximum Price Reached' . PHP_EOL . "Price: " . $record->price);
        }
    }
}
