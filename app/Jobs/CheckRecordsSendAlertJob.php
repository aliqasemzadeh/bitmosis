<?php

namespace App\Jobs;

use App\Jobs\SendNotificationJob;
use App\Models\Position;
use App\Models\Record;
use App\Models\Symbol;
use App\Traits\SetsFaLocale;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class CheckRecordsSendAlertJob implements ShouldQueue
{
    use Queueable, SetsFaLocale;

    public function __construct(public string $symbol)
    {
        //
    }

    public function handle(): void
    {
        $this->setFaLocale();

        $symbol = Symbol::where('symbol', $this->symbol)->first();
        if (!$symbol || $symbol->status !== 'active') {
            return;
        }

        bcscale(8);

        // Fetch enough records for all indicators
        $maxRecords = config('bitmosis.range_checker');
        $records = Record::where('symbol', $this->symbol)
            ->latest('id')
            ->take($maxRecords)
            ->get();

        if ($records->isEmpty()) {
            return;
        }

        $record = $records->first(); // most recent record

        // ─── SIGNAL DETECTION ─────────────────────────────────────────────

        $signals = [];

        // 1) Buy signal: price is at the N-period low AND reversal confirmed
        //    (i.e. the last `confirmation_candles` records are all rising from the dip)
        $buySignal = $this->detectBuyReversal($records);
        if ($buySignal) {
            $signals[] = 'buy';
            Log::info("[{$this->symbol}] BUY signal — reversal confirmed at price {$record->price}");
        }

        // 2) Sell signal: price is at the N-period high (manual/indicator-based)
        $max = $records->max('price');
        $isMax = ($max !== null && bccomp((string)$record->price, (string)$max) === 0);
        if ($isMax && $records->count() > 1) {
            $signals[] = 'sell';
            Log::info("[{$this->symbol}] SELL signal — price at period high {$record->price}");
        }

        // 3) Strong rise/fall trends (informational signals)
        $recentRecords = $records->take(5);
        if ($recentRecords->count() >= 5) {
            $isStrongRise = true;
            $isStrongFall = true;

            for ($i = 0; $i < $recentRecords->count() - 1; $i++) {
                $current = $recentRecords->get($i)->price;
                $next    = $recentRecords->get($i + 1)->price;

                if (bccomp((string)$current, (string)$next) <= 0) {
                    $isStrongRise = false;
                }
                if (bccomp((string)$current, (string)$next) >= 0) {
                    $isStrongFall = false;
                }
            }

            if ($isStrongRise) {
                $signals[] = 'rise';
            } elseif ($isStrongFall) {
                $signals[] = 'fall';
            }
        }

        // ─── POSITION MANAGEMENT ─────────────────────────────────────────
        $this->handlePosition($record, $signals);
    }

    /**
     * Detect a buy reversal:
     * - Current price is the minimum of the full range (or very close to it)
     * - The last `confirmation_candles` candles are consecutively rising
     *   (meaning the dip already happened and we are bouncing back)
     */
    protected function detectBuyReversal($records): bool
    {
        $confirmationCandles = (int) config('bitmosis.confirmation_candles', 2);

        // Need at least (confirmation_candles + 1) records to detect a reversal
        if ($records->count() < $confirmationCandles + 1) {
            // Fallback: treat single / too-few records as a potential buy
            return $records->count() === 1;
        }

        $min = $records->min('price');
        $max = $records->max('price');

        // Avoid buying in a flat market
        if ($min !== null && $max !== null && bccomp((string)$min, (string)$max) === 0) {
            return false;
        }

        // The record right AFTER the last `confirmation_candles` rising ones must be the dip
        // records are newest-first; index 0 = most recent
        // We need: record[confirmationCandles] is the dip (close to min), and
        //          records[0..confirmationCandles-1] are consecutively rising
        $dipRecord = $records->get($confirmationCandles);
        if (!$dipRecord) {
            return false;
        }

        // Check that the dip candle is at (or very close to) the period minimum
        // "Very close" = within 0.5% of the min
        $dipPrice = (float) $dipRecord->price;
        $minPrice = (float) $min;
        if ($minPrice <= 0) {
            return false;
        }
        $distanceFromMin = abs($dipPrice - $minPrice) / $minPrice * 100;
        if ($distanceFromMin > 0.5) {
            // Dip is not close enough to the period low → not a reversal signal
            return false;
        }

        // Check that the `confirmation_candles` records from index 0 to (confirmationCandles-1)
        // are consecutively rising (each newer record > previous newer record means ascending)
        // records are newest-first: index 0 is newest
        // So for 2 confirmation candles: records[0] > records[1] > records[2(dip)]
        for ($i = 0; $i < $confirmationCandles; $i++) {
            $newer = $records->get($i);
            $older = $records->get($i + 1);

            if (!$newer || !$older) {
                return false;
            }

            if (bccomp((string)$newer->price, (string)$older->price) <= 0) {
                // Not rising — reversal not confirmed
                return false;
            }
        }

        return true;
    }

    protected function handlePosition(Record $record, array $signals): void
    {
        $openPosition = Position::where('symbol', $this->symbol)
            ->where('status', 'open')
            ->with(['openRecord'])
            ->first();

        // ── OPEN A NEW POSITION ─────────────────────────────────────────
        if (!$openPosition) {
            if (in_array('buy', $signals)) {
                Position::create([
                    'symbol'             => $this->symbol,
                    'status'             => 'open',
                    'open_record_id'     => $record->id,
                    'trailing_stop_price' => null, // will be set by GetPriceRecordJob
                ]);
                Log::info("[{$this->symbol}] Position OPENED at record {$record->id} price {$record->price}");

                $msg = __('bitmosis.position_opened') . ': ' . $this->symbol . PHP_EOL .
                       __('bitmosis.price') . ': ' . $this->faNum(number_format((float)$record->price, 0, '.', ''));
                SendNotificationJob::dispatch($msg);
            }
            return;
        }

        // ── MANAGE EXISTING POSITION ────────────────────────────────────
        $openPrice    = (float) $openPosition->openRecord->price;
        $currentPrice = (float) $record->price;
        $profitPct    = $openPrice > 0 ? (($currentPrice - $openPrice) / $openPrice) * 100 : 0;

        // 1) Take-profit: close when profit target reached
        $profitTarget = (float) config('bitmosis.profit_target', 1.0);
        $quickProfitTarget = (float) config('bitmosis.quick_profit_target', 0.1);

        if ($profitPct >= $profitTarget) {
            $this->closePosition($openPosition, $record, $profitPct, 'Profit Target');
            return;
        }

        if ($quickProfitTarget > 0 && $profitPct >= $quickProfitTarget) {
            $this->closePosition($openPosition, $record, $profitPct, 'Quick Profit Target');
            return;
        }

        // 2) Sell signal: close on indicator-based sell
        if (in_array('sell', $signals)) {
            // Only close on sell signal if we are in profit (avoid selling at a loss due to indicator)
            if ($profitPct > 0) {
                $this->closePosition($openPosition, $record, $profitPct, 'Sell Signal');
                return;
            }
            Log::info("[{$this->symbol}] Sell signal ignored — position is at loss ({$profitPct}%), waiting for trailing stop.");
        }

        // Note: trailing stop and liquidation are handled in GetPriceRecordJob
    }

    protected function closePosition(Position $position, Record $record, float $profit, string $reason): void
    {
        $feePercentage = (float) config('bitmosis.fee_percentage', 0.05);
        $netProfit = $profit - ($profit * $feePercentage / 100);

        $position->update([
            'status'          => 'close',
            'close_record_id' => $record->id,
            'profit'          => $profit,
            'net_profit'      => $netProfit,
        ]);

        $currentPrice = (float) $record->price;
        Log::info("[{$this->symbol}] Position CLOSED ({$reason}) at record {$record->id}. Profit: {$profit}%, Net Profit: {$netProfit}%");

        $msg = __('bitmosis.position_closed') . ': ' . $this->symbol . PHP_EOL .
               __('bitmosis.price') . ': ' . $this->faNum(number_format($currentPrice, 0, '.', '')) . PHP_EOL .
               __('bitmosis.profit') . ': ' . $this->faNum(round($profit, 2)) . '٪' . PHP_EOL .
               __('bitmosis.net_profit') . ': ' . $this->faNum(round($netProfit, 2)) . '٪';
        SendNotificationJob::dispatch($msg);
    }
}
