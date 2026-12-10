<?php

namespace App\Jobs;

use App\Jobs\TradeHelper\BuySymbolJob;
use App\Jobs\TradeHelper\SaleSymbolJob;
use App\Models\Position;
use App\Models\Record;
use App\Models\Symbol;
use App\Services\Trading\PriceIndicators;
use App\Traits\BuildsAlertMessages;
use App\Traits\SetsFaLocale;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class CheckRecordsSendAlertJob implements ShouldQueue
{
    use BuildsAlertMessages, Queueable, SetsFaLocale;

    public function __construct(public string $symbol)
    {
        //
    }

    public function handle(): void
    {
        $this->setFaLocale();

        $symbol = Symbol::where('symbol', $this->symbol)->first();
        if (! $symbol || $symbol->status !== 'active') {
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

        // 1) Buy signal: dip + rising confirmation + min bounce + above EMA
        $buySignal = $this->detectBuyReversal($records);
        if ($buySignal) {
            $signals[] = 'buy';
            Log::info("[{$this->symbol}] BUY signal — reversal confirmed at price {$record->price}");
        }

        // 2) Strong rise/fall trends (informational only — do not open/close positions)
        $recentRecords = $records->take(5);
        if ($recentRecords->count() >= 5) {
            $isStrongRise = true;
            $isStrongFall = true;

            for ($i = 0; $i < $recentRecords->count() - 1; $i++) {
                $current = $recentRecords->get($i)->price;
                $next = $recentRecords->get($i + 1)->price;

                if (bccomp((string) $current, (string) $next) <= 0) {
                    $isStrongRise = false;
                }
                if (bccomp((string) $current, (string) $next) >= 0) {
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
     * - Dip candle is at (or very close to) the period minimum
     * - The last `confirmation_candles` candles are consecutively rising
     * - Bounce from dip to latest price meets `min_bounce_pct`
     * - Latest price is above the EMA trend filter
     */
    protected function detectBuyReversal(Collection $records): bool
    {
        $confirmationCandles = (int) config('bitmosis.confirmation_candles', 2);
        $emaPeriod = (int) config('bitmosis.ema_period', 240);
        $minBouncePct = (float) config('bitmosis.min_bounce_pct', 0.15);

        // Need enough records for confirmation AND EMA (no soft fallbacks)
        $requiredRecords = max($confirmationCandles + 1, $emaPeriod);
        if ($records->count() < $requiredRecords) {
            return false;
        }

        $min = $records->min('price');
        $max = $records->max('price');

        // Avoid buying in a flat market
        if ($min !== null && $max !== null && bccomp((string) $min, (string) $max) === 0) {
            return false;
        }

        // records are newest-first; index 0 = most recent
        // record[confirmationCandles] is the dip; records[0..confirmationCandles-1] must rise
        $dipRecord = $records->get($confirmationCandles);
        $latestRecord = $records->first();
        if (! $dipRecord || ! $latestRecord) {
            return false;
        }

        $dipPrice = (float) $dipRecord->price;
        $latestPrice = (float) $latestRecord->price;
        $minPrice = (float) $min;
        if ($minPrice <= 0 || $dipPrice <= 0) {
            return false;
        }

        // Dip must be within 0.5% of the period low
        $distanceFromMin = abs($dipPrice - $minPrice) / $minPrice * 100;
        if ($distanceFromMin > 0.5) {
            return false;
        }

        // Consecutive rising confirmation candles
        for ($i = 0; $i < $confirmationCandles; $i++) {
            $newer = $records->get($i);
            $older = $records->get($i + 1);

            if (! $newer || ! $older) {
                return false;
            }

            if (bccomp((string) $newer->price, (string) $older->price) <= 0) {
                return false;
            }
        }

        // Minimum bounce strength from dip to latest
        $bouncePct = (($latestPrice - $dipPrice) / $dipPrice) * 100;
        if ($bouncePct < $minBouncePct) {
            return false;
        }

        // Trend filter: only buy above EMA
        $pricesOldestFirst = $records
            ->sortBy('id')
            ->values()
            ->pluck('price')
            ->all();

        $ema = PriceIndicators::ema($pricesOldestFirst, $emaPeriod);
        if ($ema === null || $latestPrice <= $ema) {
            return false;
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
        if (! $openPosition) {
            if (in_array('buy', $signals, true)) {
                if (! $this->canOpenAfterCooldown()) {
                    Log::info("[{$this->symbol}] BUY signal ignored — entry cooldown active");

                    return;
                }

                $position = Position::create([
                    'symbol' => $this->symbol,
                    'status' => 'open',
                    'open_record_id' => $record->id,
                    'trailing_stop_price' => null, // will be set by GetPriceRecordJob
                ]);
                Log::info("[{$this->symbol}] Position OPENED at record {$record->id} price {$record->price}");

                BuySymbolJob::dispatch($position->id);

                [$sms, $rich] = $this->openedAlertMessages($this->symbol, (float) $record->price);
                SendNotificationJob::dispatch($sms, $rich);
            }

            return;
        }

        // ── MANAGE EXISTING POSITION ────────────────────────────────────
        $openPrice = (float) $openPosition->openRecord->price;
        $currentPrice = (float) $record->price;
        $profitPct = $openPrice > 0 ? (($currentPrice - $openPrice) / $openPrice) * 100 : 0;
        $netProfitPct = Position::netProfitFromGross($profitPct);

        // Take-profit: close only when NET profit (after fees) hits the target
        $profitTarget = (float) config('bitmosis.profit_target', 1.0);
        $quickProfitTarget = (float) config('bitmosis.quick_profit_target', 0);

        if ($netProfitPct >= $profitTarget) {
            $this->closePosition($openPosition, $record, $profitPct, 'Profit Target');

            return;
        }

        if ($quickProfitTarget > 0 && $netProfitPct >= $quickProfitTarget) {
            $this->closePosition($openPosition, $record, $profitPct, 'Quick Profit Target');

            return;
        }

        // Note: trailing stop and liquidation are handled in GetPriceRecordJob
        // Period-high "sell" exits were removed in favor of profit target + trailing stop
    }

    /**
     * After a close/liquidate, wait for N new records before opening again.
     */
    protected function canOpenAfterCooldown(): bool
    {
        $cooldown = (int) config('bitmosis.entry_cooldown_records', 5);
        if ($cooldown <= 0) {
            return true;
        }

        $lastClosed = Position::where('symbol', $this->symbol)
            ->whereIn('status', ['close', 'liquidated'])
            ->latest('id')
            ->first();

        if (! $lastClosed) {
            return true;
        }

        $exitRecordId = $lastClosed->close_record_id ?? $lastClosed->liquidated_record_id;
        if (! $exitRecordId) {
            return true;
        }

        $recordsSinceExit = Record::where('symbol', $this->symbol)
            ->where('id', '>', $exitRecordId)
            ->count();

        return $recordsSinceExit >= $cooldown;
    }

    protected function closePosition(Position $position, Record $record, float $profit, string $reason): void
    {
        $netProfit = Position::netProfitFromGross($profit);

        $position->update([
            'status' => 'close',
            'close_record_id' => $record->id,
            'profit' => $profit,
            'net_profit' => $netProfit,
        ]);

        SaleSymbolJob::dispatch($position->id);

        $currentPrice = (float) $record->price;
        Log::info("[{$this->symbol}] Position CLOSED ({$reason}) at record {$record->id}. Profit: {$profit}%, Net Profit: {$netProfit}%");

        [$sms, $rich] = $this->closedAlertMessages($this->symbol, $currentPrice, $profit, $netProfit, $reason);
        SendNotificationJob::dispatch($sms, $rich);
    }
}
