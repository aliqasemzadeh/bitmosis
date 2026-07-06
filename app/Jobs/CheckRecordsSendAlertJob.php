<?php

namespace App\Jobs;

use App\Jobs\SendNotificationJob;
use App\Models\Position;
use App\Models\Record;
use App\Traits\SetsFaLocale;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class CheckRecordsSendAlertJob implements ShouldQueue
{
    use Queueable, SetsFaLocale;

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
        $this->setFaLocale();

        $hour = now()->hour;
        // if ($hour >= 22 || $hour < 5) {
        //    return;
        // }

        bcscale(8);

        $record = Record::where('symbol', $this->symbol)->latest('id')->first();

        if (!$record) {
            return;
        }

        $maxRecords = config('bitmosis.range_checker');

        $records = Record::where('symbol', $this->symbol)
            ->latest('id')
            ->take($maxRecords)
            ->get();

        if ($records->isEmpty()) {
            return;
        }

        $max = $records->max('price');
        $min = $records->min('price');

        if ($max !== null && $min !== null && $record->price !== null) {
            $priceStr = (string) $record->price;
            $maxStr   = (string) $max;
            $minStr   = (string) $min;

            $isMax = (bccomp($priceStr, $maxStr) === 0);
            $isMin = (bccomp($priceStr, $minStr) === 0);
        } else {
            // مدیریت حالتی که دیتایی وجود ندارد یا قیمت نال است
            $isMax = false;
            $isMin = false;
        }

        if ($isMax && $isMin) {
            // If both are true (e.g., constant price or single record), do nothing or prioritize
            $isMax = false;
            $isMin = false;
        }

        // if only one record exists, it will be both max and min, but we want to alert on it if it's the first one?
        // Actually, if we have only 1 record, $isMax and $isMin will both be true, then reset to false above.
        // If user wants alert "at least when it's min", maybe we should allow it if it's the only record.
        if ($records->count() === 1) {
            $isMin = true;
        }

        // Trend detection for the last 15 records
        $recentRecords = $records->take(15);
        $isStrongFall = false;
        $isStrongRise = false;

        if ($recentRecords->count() >= 15) {
            $isStrongRise = true;
            $isStrongFall = true;

            for ($i = 0; $i < $recentRecords->count() - 1; $i++) {
                $current = $recentRecords->get($i)->price;
                $next = $recentRecords->get($i + 1)->price;

                // For ascending (Strong Rise), current (more recent) must be greater than next (older)
                if (bccomp($current, $next) <= 0) {
                    $isStrongRise = false;
                }
                // For descending (Strong Fall), current (more recent) must be less than next (older)
                if (bccomp($current, $next) >= 0) {
                    $isStrongFall = false;
                }
            }
        }

        // Calculate average price for the 24-hour window
        $avgPrice = $records->avg('price');
        $isBelowAverage = $avgPrice !== null && $record->price !== null
            && bccomp((string) $record->price, (string) $avgPrice) < 0;

        // Format values: remove all decimals
        $formattedPrice = number_format((float)$record->price, 0, '.', '');
        $formattedAvg = number_format((float)$avgPrice, 0, '.', '');
        $message = __('bitmosis.alert') . ': ' . $this->symbol . PHP_EOL .
            __('bitmosis.price') . ": " . $formattedPrice;

        $shouldSend = false;
        $signals = [];

        if ($isMin) {
            $message .= PHP_EOL . __('bitmosis.min_price') . PHP_EOL . __('bitmosis.buy');
            $shouldSend = true;
            $signals[] = 'buy';
            Log::info("Alert: " . $this->symbol . " - Minimum Price Reached - Price: " . $record->price);
        } elseif ($isMax) {
            $message .= PHP_EOL . __('bitmosis.max_price') . PHP_EOL . __('bitmosis.sell');
            $shouldSend = true;
            $signals[] = 'sell';
            Log::info("Alert: " . $this->symbol . " - Maximum Price Reached - Price: " . $record->price);
        }

        if ($isBelowAverage) {
            $message .= PHP_EOL . __('bitmosis.below_average') . ' (' . __('bitmosis.average') . ': ' . $formattedAvg . ')' . PHP_EOL . __('bitmosis.buy');
            $shouldSend = true;
            $signals[] = 'buy';
            Log::info("Alert: " . $this->symbol . " - Price Below Average - Price: " . $record->price . " - Average: " . $avgPrice);
        }

        if ($isStrongRise) {
            $message .= PHP_EOL . __('bitmosis.trend') . ": " . __('bitmosis.strong_rise');
            $shouldSend = true;
            $signals[] = 'rise';
        } elseif ($isStrongFall) {
            $message .= PHP_EOL . __('bitmosis.trend') . ": " . __('bitmosis.strong_fall');
            $shouldSend = true;
            $signals[] = 'fall';
        }

        if ($shouldSend) {
            sort($signals);
            $currentSignalsKey = implode(',', array_unique($signals));
            $cacheKey = "last_alert_{$this->symbol}";
            $lastAlertTime = Cache::get($cacheKey . "_time");

            if ($lastAlertTime && now()->diffInMinutes($lastAlertTime) < 60) {
                Log::info("Alert suppressed for {$this->symbol} due to 1-hour throttle. Signals: {$currentSignalsKey}");
                return;
            }

            // If we are here, we send the alert and update the cache time
            Cache::put($cacheKey . "_time", now(), now()->addHours(24));

            SendNotificationJob::dispatch($message);
        }

        $this->handlePosition($record, $signals, $isStrongFall);
    }

    protected function handlePosition(Record $record, array $signals, bool $isStrongFall): void
    {
        $openPosition = Position::where('symbol', $this->symbol)
            ->where('status', 'open')
            ->first();

        if (!$openPosition) {
            if (in_array('buy', $signals)) {
                Position::create([
                    'symbol'         => $this->symbol,
                    'status'         => 'open',
                    'open_record_id' => $record->id,
                ]);
                Log::info("Position opened for {$this->symbol} at record {$record->id}");

                $msg = __('bitmosis.position_opened') . ': ' . $this->symbol . PHP_EOL .
                       __('bitmosis.price') . ': ' . number_format((float)$record->price, 0, '.', '');
                SendNotificationJob::dispatch($msg);
            }
            return;
        }

        // If we have an open position, check for sell or liquidation
        if (in_array('sell', $signals)) {
            $openPrice = $openPosition->openRecord->price;
            $closePrice = $record->price;

            $profit = 0;
            if ($openPrice > 0) {
                $profit = (($closePrice - $openPrice) / $openPrice) * 100;
            }

            $openPosition->update([
                'status'          => 'close',
                'close_record_id' => $record->id,
                'profit'          => $profit,
            ]);
            Log::info("Position closed for {$this->symbol} at record {$record->id}. Profit: {$profit}%");

            $msg = __('bitmosis.position_closed') . ': ' . $this->symbol . PHP_EOL .
                   __('bitmosis.price') . ': ' . number_format((float)$record->price, 0, '.', '') . PHP_EOL .
                   __('bitmosis.profit') . ': ' . round($profit, 2) . '%';
            SendNotificationJob::dispatch($msg);
        } elseif ($isStrongFall) {
            // Liquidation logic: price dropped significantly while holding
            $openPrice = $openPosition->openRecord->price;
            $closePrice = $record->price;

            $profit = 0;
            if ($openPrice > 0) {
                $profit = (($closePrice - $openPrice) / $openPrice) * 100;
            }

            $openPosition->update([
                'status'                => 'liquidated',
                'liquidated_record_id' => $record->id,
                'profit'                => $profit,
            ]);
            Log::info("Position liquidated for {$this->symbol} at record {$record->id}. Loss: {$profit}%");

            $msg = __('bitmosis.position_liquidated') . ': ' . $this->symbol . PHP_EOL .
                   __('bitmosis.price') . ': ' . number_format((float)$record->price, 0, '.', '') . PHP_EOL .
                   __('bitmosis.profit') . ': ' . round($profit, 2) . '%';
            SendNotificationJob::dispatch($msg);
        }
    }
}
