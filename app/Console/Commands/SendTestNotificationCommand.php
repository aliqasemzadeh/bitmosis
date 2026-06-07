<?php

namespace App\Console\Commands;

use App\Jobs\SendNotificationJob;
use Illuminate\Console\Command;

class SendTestNotificationCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-test-notification {message=Test Message}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send a test notification through all active channels';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $message = $this->argument('message');

        if (str_contains($message, ',')) {
            [$type, $symbol] = explode(',', $message);
            $type = strtolower(trim($type));
            $symbol = trim($symbol);

            if ($type === 'max') {
                $maxPrice = \App\Models\Record::where('symbol', $symbol)->max('price');
                $maxPrice = number_format((float)$maxPrice, 0, '.', '');
                $message = "حداکثر قیمت برای {$symbol}: {$maxPrice}";
            } elseif ($type === 'min') {
                $minPrice = \App\Models\Record::where('symbol', $symbol)->min('price');
                $minPrice = number_format((float)$minPrice, 0, '.', '');
                $message = "حداقل قیمت برای {$symbol}: {$minPrice}";
            }
        } elseif (trim(strtoupper($message)) === 'BTC') {
            $symbol = 'BTC';
            $maxPrice = \App\Models\Record::where('symbol', $symbol)->max('price');
            $minPrice = \App\Models\Record::where('symbol', $symbol)->min('price');
            $lastPrice = \App\Models\Record::where('symbol', $symbol)->latest()->value('price');

            $maxPrice = number_format((float)$maxPrice, 0, '.', '');
            $minPrice = number_format((float)$minPrice, 0, '.', '');
            $lastPrice = number_format((float)$lastPrice, 0, '.', '');

            $message = "قیمت BTC: {$lastPrice}\nحداکثر: {$maxPrice}\nحداقل: {$minPrice}";
        }

        $this->info("Dispatching test notification: {$message}");

        SendNotificationJob::dispatch($message);

        $this->info('Test notification dispatched.');
    }
}
