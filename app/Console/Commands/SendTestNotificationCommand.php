<?php

namespace App\Console\Commands;

use App\Jobs\SendNotificationJob;
use App\Traits\SetsFaLocale;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:send-test-notification-command {message=Test Message}')]
#[Description('Send a test notification through all active channels')]
class SendTestNotificationCommand extends Command
{
    use SetsFaLocale;

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->setFaLocale();

        $message = $this->argument('message');

        if (str_contains($message, ',')) {
            $parts = explode(',', $message);
            if (count($parts) === 3 && strtolower(trim($parts[0])) === 'test') {
                $symbol = strtoupper(trim($parts[1]));
                $type = strtolower(trim($parts[2]));

                $this->sendAdvancedTest($symbol, $type);
                return;
            }

            [$type, $symbol] = explode(',', $message);
            $type = strtolower(trim($type));
            $symbol = trim($symbol);

            if ($type === 'max') {
                $maxPrice = \App\Models\Record::where('symbol', $symbol)->max('price');
                $maxPrice = $this->faNum(number_format((float)$maxPrice, 0, '.', ''));
                $message = __('bitmosis.max_price') . " {$symbol}: {$maxPrice}";
            } elseif ($type === 'min') {
                $minPrice = \App\Models\Record::where('symbol', $symbol)->min('price');
                $minPrice = $this->faNum(number_format((float)$minPrice, 0, '.', ''));
                $message = __('bitmosis.min_price') . " {$symbol}: {$minPrice}";
            }
        } elseif (trim(strtoupper($message)) === 'BTC') {
            $symbol = 'BTC';
            $maxPrice = \App\Models\Record::where('symbol', $symbol)->max('price');
            $minPrice = \App\Models\Record::where('symbol', $symbol)->min('price');
            $lastPrice = \App\Models\Record::where('symbol', $symbol)->latest()->value('price');

            $maxPrice = $this->faNum(number_format((float)$maxPrice, 0, '.', ''));
            $minPrice = $this->faNum(number_format((float)$minPrice, 0, '.', ''));
            $lastPrice = $this->faNum(number_format((float)$lastPrice, 0, '.', ''));

            $message = __('bitmosis.price') . " {$symbol}: {$lastPrice}\n" . __('bitmosis.max') . ": {$maxPrice}\n" . __('bitmosis.min') . ": {$minPrice}";
        }

        $this->info("Dispatching test notification: {$message}");

        SendNotificationJob::dispatch($message);

        $this->info('Test notification dispatched.');
    }

    /**
     * Send advanced test notification matching CheckRecordsSendAlertJob format
     */
    protected function sendAdvancedTest(string $symbol, string $type)
    {
        $record = \App\Models\Record::where('symbol', $symbol)->latest()->first();
        if (!$record) {
            $this->error("No records found for symbol: {$symbol}");
            return;
        }

        $maxRecords = config('bitmosis.range_checker');

        $records = \App\Models\Record::where('symbol', $symbol)
            ->latest()
            ->take($maxRecords)
            ->get();

        $max = $records->max('price');
        $min = $records->min('price');

        // Formatting
        $formattedPrice = $this->faNum(number_format((float)$record->price, 0, '.', ''));

        if ($type === 'min') {
            $fullMessage = __('bitmosis.alert') . ': ' . $symbol . PHP_EOL .
                __('bitmosis.min_price') . PHP_EOL .
                __('bitmosis.price') . ": " . $formattedPrice . PHP_EOL .
                __('bitmosis.buy');
        } else {
            $fullMessage = __('bitmosis.alert') . ': ' . $symbol . PHP_EOL .
                __('bitmosis.max_price') . PHP_EOL .
                __('bitmosis.price') . ": " . $formattedPrice . PHP_EOL .
                __('bitmosis.buy');
        }

        $this->info("Dispatching advanced test notification for {$symbol} ({$type})");
        SendNotificationJob::dispatch($fullMessage);
        $this->info('Test notification dispatched.');
    }
}
