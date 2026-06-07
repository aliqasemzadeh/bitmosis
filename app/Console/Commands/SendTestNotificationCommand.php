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

        // EMA & RSI Logic similar to CheckRecordsSendAlertJob
        $emaPeriod = config('bitmosis.ema_period');
        $maxRecords = max(config('bitmosis.range_checker') + 1, $emaPeriod);

        $records = \App\Models\Record::where('symbol', $symbol)
            ->latest()
            ->take($maxRecords)
            ->get()
            ->reverse();

        // Calculate RSI
        $changes = [];
        for ($i = 1; $i < $records->count(); $i++) {
            $changes[] = $records[$i]->price - $records[$i - 1]->price;
        }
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
        $avgGain = array_sum(array_slice($gains, -config('bitmosis.range_checker'))) / config('bitmosis.range_checker');
        $avgLoss = array_sum(array_slice($losses, -config('bitmosis.range_checker'))) / config('bitmosis.range_checker');
        if ($avgLoss == 0) {
            $rsi = 100;
        } else {
            $rs = $avgGain / $avgLoss;
            $rsi = 100 - (100 / (1 + $rs));
        }

        // Calculate EMA
        $ema = null;
        $emaBias = null;
        if ($records->count() >= $emaPeriod) {
            $sma = 0;
            for ($i = 0; $i < $emaPeriod; $i++) {
                $sma += $records[$i]->price;
            }
            $sma /= $emaPeriod;
            $multiplier = 2 / ($emaPeriod + 1);
            $ema = $sma;
            for ($i = $emaPeriod; $i < $records->count(); $i++) {
                $ema = ($records[$i]->price - $ema) * $multiplier + $ema;
            }
            if ($record->price > $ema) {
                $priceDifference = ($record->price - $ema) / $ema * 100;
                if ($priceDifference > 5) {
                    $emaBias = "بسیار صعودی";
                } elseif ($priceDifference > 2) {
                    $emaBias = "صعودی";
                } else {
                    $emaBias = "کمی صعودی";
                }
            } else {
                $priceDifference = ($ema - $record->price) / $ema * 100;
                if ($priceDifference > 5) {
                    $emaBias = "بسیار نزولی";
                } elseif ($priceDifference > 2) {
                    $emaBias = "نزولی";
                } else {
                    $emaBias = "کمی نزولی";
                }
            }
        }

        // Formatting (Exact match with CheckRecordsSendAlertJob)
        $formattedPrice = number_format((float)$record->price, 0, '.', '');
        $formattedRsi = number_format((float)$rsi, 0, '.', '');
        $emaMessage = $ema !== null ? PHP_EOL . "EMA: " . number_format($ema, 0, '.', '') : '';
        $emaSignal = $ema !== null ? PHP_EOL . "روند: " . $emaBias : '';

        if ($type === 'min') {
            $fullMessage = "🟢🟢🟢" . PHP_EOL .
                'هشدار: ' . $symbol . PHP_EOL .
                'حداقل قیمت' . PHP_EOL .
                "قیمت: " . $formattedPrice . PHP_EOL .
                "RSI: " . $formattedRsi .
                $emaMessage .
                $emaSignal;
        } else {
            $fullMessage = "🔴🔴🔴" . PHP_EOL .
                'هشدار: ' . $symbol . PHP_EOL .
                'حداکثر قیمت' . PHP_EOL .
                "قیمت: " . $formattedPrice . PHP_EOL .
                "RSI: " . $formattedRsi .
                $emaMessage .
                $emaSignal;
        }

        $this->info("Dispatching advanced test notification for {$symbol} ({$type})");
        SendNotificationJob::dispatch($fullMessage);
        $this->info('Test notification dispatched.');
    }
}
