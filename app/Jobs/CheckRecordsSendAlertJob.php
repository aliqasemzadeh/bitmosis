<?php

namespace App\Jobs;

use App\Jobs\Notification\SendSmsMessageJob;
use App\Jobs\Notification\SendTelegramMessageJob;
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

        // Get more records for EMA calculation
        $emaPeriod = config('bitmosis.ema_period');
        $maxRecords = max(config('bitmosis.range_checker') + 1, $emaPeriod);

        $records = Record::where('symbol', $this->symbol)
            ->latest()
            ->take($maxRecords)
            ->get()
            ->reverse();

        $max = $records->max('price');
        $min = $records->min('price');
        // Get BTC records for RSI calculation


        // Calculate price changes
        $changes = [];
        for ($i = 1; $i < $records->count(); $i++) {
            $changes[] = $records[$i]->price - $records[$i - 1]->price;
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

        // Calculate 200-EMA
        $ema = null;
        $emaBias = null;
        if ($records->count() >= $emaPeriod) {
            // First calculate SMA for the first EMA value
            $sma = 0;
            for ($i = 0; $i < $emaPeriod; $i++) {
                $sma += $records[$i]->price;
            }
            $sma /= $emaPeriod;

            // Calculate the multiplier
            $multiplier = 2 / ($emaPeriod + 1);

            // Calculate EMA
            $ema = $sma;
            for ($i = $emaPeriod; $i < $records->count(); $i++) {
                $ema = ($records[$i]->price - $ema) * $multiplier + $ema;
            }

            // Calculate EMA bias
            if ($record->price > $ema) {
                $priceDifference = ($record->price - $ema) / $ema * 100;
                if ($priceDifference > 5) {
                    $emaBias = "Strongly Bullish";
                } elseif ($priceDifference > 2) {
                    $emaBias = "Moderately Bullish";
                } else {
                    $emaBias = "Slightly Bullish";
                }
            } else {
                $priceDifference = ($ema - $record->price) / $ema * 100;
                if ($priceDifference > 5) {
                    $emaBias = "Strongly Bearish";
                } elseif ($priceDifference > 2) {
                    $emaBias = "Moderately Bearish";
                } else {
                    $emaBias = "Slightly Bearish";
                }
            }
        }

        // Format price: remove decimals if symbol is BTC
        $formattedPrice = $record->price;
        if (str_contains(strtoupper($this->symbol), 'BTC')) {
            $formattedPrice = number_format((float)$record->price, 0, '.', '');
        }

        if (bccomp($record->price, $min) == -1 || abs($record->price - $min) < ($record->price * 0.0000001)) {
            $emaMessage = $ema !== null ? PHP_EOL . "200-EMA: " . number_format($ema, 8) : '';
            $emaSignal = '';
            if ($ema !== null) {
                $emaSignal = PHP_EOL . "200-EMA Bias: " . $emaBias;
            }

            SendTelegramMessageJob::dispatch("🟢🟢🟢" . PHP_EOL .
                'Alert: ' . $this->symbol . PHP_EOL .
                'Minimum Price Reached.' . PHP_EOL .
                "Price: " . $formattedPrice . PHP_EOL .
                "RSI: " . $rsi .
                $emaMessage .
                $emaSignal, 7689284719);
            Log::info("Alert: " . $this->symbol . PHP_EOL . 'Minimum Price Reached' . PHP_EOL . "Price: " . $record->price);

            // Original buy signal with RSI condition
            if ($rsi > 70) {
                SendTelegramMessageJob::dispatch("🟢🟢🟢" . PHP_EOL .
                    'Alert: ' . $this->symbol . PHP_EOL .
                    'Buy.' . PHP_EOL .
                    "Price: " . $formattedPrice . PHP_EOL .
                    "RSI: " . $rsi .
                    $emaMessage .
                    $emaSignal, 7689284719);
                Log::info("Alert: " . $this->symbol . PHP_EOL . 'Buy' . PHP_EOL . "Price: " . $record->price);

                // Send SMS to configured phones
                $smsText = "🟢🟢🟢" . PHP_EOL .
                    "سیگنال خرید" . PHP_EOL .
                    "نماد: " . $this->symbol . PHP_EOL .
                    "قیمت: " . $formattedPrice . PHP_EOL .
                    "RSI: " . round($rsi, 2);

                foreach (config('sms.phones', []) as $phone) {
                    SendSmsMessageJob::dispatch($phone, $smsText);
                }
            }
        }


        if (bccomp($record->price, $max) == 1 || abs($record->price - $max) < ($record->price * 0.0000001)) {
            $emaMessage = $ema !== null ? PHP_EOL . "200-EMA: " . number_format($ema, 8) : '';
            $emaSignal = '';
            if ($ema !== null) {
                $emaSignal = PHP_EOL . "200-EMA Bias: " . $emaBias;
            }

            SendTelegramMessageJob::dispatch("🔴🔴🔴" . PHP_EOL .
                'Alert: ' . $this->symbol . PHP_EOL .
                'Maximum Price Reached.' . PHP_EOL .
                "Price: " . $formattedPrice . PHP_EOL .
                "RSI: " . $rsi .
                $emaMessage .
                $emaSignal, 7689284719);
            Log::info("Alert: " . $this->symbol . PHP_EOL . 'Maximum Price Reached' . PHP_EOL . "Price: " . $record->price);

            // Original sale signal with RSI condition
            if ($rsi < 30) {
                SendTelegramMessageJob::dispatch("🔴🔴🔴" . PHP_EOL .
                    'Alert: ' . $this->symbol . PHP_EOL .
                    'Sale.' . PHP_EOL .
                    "Price: " . $formattedPrice . PHP_EOL .
                    "RSI: " . $rsi .
                    $emaMessage .
                    $emaSignal, 7689284719);
                Log::info("Alert: " . $this->symbol . PHP_EOL . 'Sale' . PHP_EOL . "Price: " . $record->price);

                // Send SMS to configured phones
                $smsText = "🔴🔴🔴" . PHP_EOL .
                    "سیگنال فروش" . PHP_EOL .
                    "نماد: " . $this->symbol . PHP_EOL .
                    "قیمت: " . $formattedPrice . PHP_EOL .
                    "RSI: " . round($rsi, 2);

                foreach (config('sms.phones', []) as $phone) {
                    SendSmsMessageJob::dispatch($phone, $smsText);
                }
            }
        }

        if (date('i') == 5) {
            $emaInfo = '';
            if ($ema !== null) {
                $emaInfo = '200-EMA: ' . number_format($ema, 8) . PHP_EOL
                    . '200-EMA Bias: ' . $emaBias . PHP_EOL;
            }

            SendTelegramMessageJob::dispatch(
                "🈁🈁🈁" . PHP_EOL . 'Detail: ' . PHP_EOL
                . $this->symbol . PHP_EOL
                . 'Price: ' . $formattedPrice . PHP_EOL
                . 'RSI: ' . $rsi . PHP_EOL
                . $emaInfo
                . 'Minimum: ' . $min . PHP_EOL
                . 'Maximum: ' . $max . PHP_EOL
                ,
                7689284719
            );
        }

    }
}
