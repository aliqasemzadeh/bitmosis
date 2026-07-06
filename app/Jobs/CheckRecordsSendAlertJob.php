<?php

namespace App\Jobs;

use App\Jobs\SendNotificationJob;
use App\Models\Position;
use App\Models\Record;
use App\Models\Symbol;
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

        $symbol = Symbol::where('symbol', $this->symbol)->first();
        if (!$symbol || $symbol->status !== 'active') {
            return;
        }

        $hour = now()->hour;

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

        // Trend detection for the last 5 records
        $recentRecords = $records->take(5);
        $isStrongFall = false;
        $isStrongRise = false;

        if ($recentRecords->count() >= 5) {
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

        $signals = [];

        if ($isMin) {
            $signals[] = 'buy';
            Log::info("Alert: " . $this->symbol . " - Minimum Price Reached - Price: " . $record->price);
        } elseif ($isMax) {
            $signals[] = 'sell';
            Log::info("Alert: " . $this->symbol . " - Maximum Price Reached - Price: " . $record->price);
        }

        if ($isStrongRise) {
            $signals[] = 'rise';
        } elseif ($isStrongFall) {
            $signals[] = 'fall';
        }

        $this->handlePosition($record, $signals, $isStrongFall);
    }

    protected function handlePosition(Record $record, array $signals, bool $isStrongFall): void
    {
        $openPosition = Position::where('symbol', $this->symbol)
            ->where('status', 'open')
            ->with(['symbolRelation', 'openRecord'])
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
                       __('bitmosis.price') . ': ' . $this->faNum(number_format((float)$record->price, 0, '.', ''));
                SendNotificationJob::dispatch($msg);
            }
            return;
        }

        // If we have an open position, check for sell or liquidation
        $openPrice = (float) $openPosition->openRecord->price;
        $currentPrice = (float) $record->price;

        if ($currentPrice <= $openPrice) {
            $profit = 0;
            if ($openPrice > 0) {
                $profit = (($currentPrice - $openPrice) / $openPrice) * 100;
            }

            $openPosition->update([
                'status'          => 'close',
                'close_record_id' => $record->id,
                'profit'          => $profit,
            ]);
            Log::info("Position closed (Price <= OpenPrice) for {$this->symbol} at record {$record->id}. Profit: {$profit}%");

            $msg = __('bitmosis.position_closed') . ': ' . $this->symbol . PHP_EOL .
                   __('bitmosis.price') . ': ' . $this->faNum(number_format($currentPrice, 0, '.', '')) . PHP_EOL .
                   __('bitmosis.profit') . ': ' . $this->faNum(round($profit, 2)) . '٪';
            SendNotificationJob::dispatch($msg);

            return;
        }

        if (in_array('sell', $signals)) {
            $closePrice = $currentPrice;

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
                   __('bitmosis.price') . ': ' . $this->faNum(number_format($currentPrice, 0, '.', '')) . PHP_EOL .
                   __('bitmosis.profit') . ': ' . $this->faNum(round($profit, 2)) . '٪';
            SendNotificationJob::dispatch($msg);
        } elseif ($isStrongFall || $openPosition->current_profit <= -5) {
            // Liquidation logic: price dropped significantly while holding
            $closePrice = $currentPrice;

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
                   __('bitmosis.price') . ': ' . $this->faNum(number_format($currentPrice, 0, '.', '')) . PHP_EOL .
                   __('bitmosis.profit') . ': ' . $this->faNum(round($profit, 2)) . '٪';
            SendNotificationJob::dispatch($msg);
        }
    }
}
