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

        // Format values: remove all decimals
        $formattedPrice = number_format((float)$record->price, 0, '.', '');
        $formattedMin = number_format((float)$min, 0, '.', '');
        $formattedMax = number_format((float)$max, 0, '.', '');

        if (bccomp($record->price, $min) == -1 || abs($record->price - $min) < ($record->price * 0.0000001)) {
            SendNotificationJob::dispatch(__('bitmosis.alert') . ': ' . $this->symbol . PHP_EOL .
                __('bitmosis.min_price') . PHP_EOL .
                __('bitmosis.price') . ": " . $formattedPrice . PHP_EOL .
                __('bitmosis.buy'));
            Log::info("Alert: " . $this->symbol . PHP_EOL . 'Minimum Price Reached' . PHP_EOL . "Price: " . $record->price);
        }

        if (bccomp($record->price, $max) == 1 || abs($record->price - $max) < ($record->price * 0.0000001)) {
            SendNotificationJob::dispatch(__('bitmosis.alert') . ': ' . $this->symbol . PHP_EOL .
                __('bitmosis.max_price') . PHP_EOL .
                __('bitmosis.price') . ": " . $formattedPrice . PHP_EOL .
                __('bitmosis.buy'));
            Log::info("Alert: " . $this->symbol . PHP_EOL . 'Maximum Price Reached' . PHP_EOL . "Price: " . $record->price);
        }

        if (date('i') == 5) {
            SendNotificationJob::dispatch(
                $this->symbol . PHP_EOL
                . __('bitmosis.price') . ': ' . $formattedPrice . PHP_EOL
                . __('bitmosis.min') . ': ' . $formattedMin . PHP_EOL
                . __('bitmosis.max') . ': ' . $formattedMax . PHP_EOL
            );
        }
    }
}
