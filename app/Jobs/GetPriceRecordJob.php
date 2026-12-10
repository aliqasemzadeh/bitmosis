<?php

namespace App\Jobs;

use App\Models\Record;
use App\Models\Symbol;
use App\Traits\SetsFaLocale;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Jobs\CheckRecordsSendAlertJob;
use App\Models\Position;
use App\Jobs\SendNotificationJob;

class GetPriceRecordJob implements ShouldQueue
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

        if (! $symbol) {
            Log::warning("GetPriceRecordJob: symbol [{$this->symbol}] not found");

            return;
        }

        try {
            $pendingRequest = Http::withoutVerifying();

            if (config('bitmosis.price_proxy.enabled')) {
                $pendingRequest->withOptions([
                    'proxy' => config('bitmosis.price_proxy.url'),
                ]);
            }

            $data = $pendingRequest->get("https://public-osmosis-api.numia.xyz/tokens/v2/" . $this->symbol)->json();

            $price = $this->resolvePrice($data, (int) $symbol->row_number);

            if ($price === null) {
                Log::warning("GetPriceRecordJob: no valid price for [{$this->symbol}] (row_number={$symbol->row_number})");

                return;
            }

            $record = new Record();
            $record->symbol = $this->symbol;
            $record->price = $price;
            $record->save();

            Cache::forget('symbol_latest_record_' . $this->symbol);

            $this->handleClosePosition($record);
        } catch (\Exception $e) {
            Log::error("GetPriceRecordJob: " . $e->getMessage());
        }
    }

    /**
     * Prefer the configured API row when it has a numeric price; otherwise
     * fall back to the first token entry that has a usable price.
     */
    protected function resolvePrice(mixed $data, int $rowNumber): ?float
    {
        if (! is_array($data) || $data === []) {
            return null;
        }

        $preferred = $data[$rowNumber]['price'] ?? null;

        if (is_numeric($preferred)) {
            return (float) $preferred;
        }

        foreach ($data as $token) {
            $candidate = $token['price'] ?? null;

            if (is_numeric($candidate)) {
                return (float) $candidate;
            }
        }

        return null;
    }

    protected function handleClosePosition(Record $record): void
    {
        $openPosition = Position::where('symbol', $this->symbol)
            ->where('status', 'open')
            ->with(['openRecord'])
            ->first();

        if (!$openPosition) {
            return;
        }

        $openPrice    = (float) $openPosition->openRecord->price;
        $currentPrice = (float) $record->price;

        if ($openPrice <= 0) {
            return;
        }

        $profitPct = (($currentPrice - $openPrice) / $openPrice) * 100;

        // ── 1) HARD STOP-LOSS (Liquidation) ───────────────────────────────
        // If loss exceeds the configured liquidation threshold, close immediately
        $liquidationLoss = (float) config('bitmosis.liquidation_loss', -7.0);
        if ($profitPct <= $liquidationLoss) {
            $this->liquidatePosition($openPosition, $record, $profitPct);
            return;
        }

        // ── 2) TRAILING STOP ──────────────────────────────────────────────
        // Update the highest price seen since entry (trailing_stop_price stores the "high watermark")
        $trailingStopPct = (float) config('bitmosis.trailing_stop', 0);

        // Only run trailing stop logic if it's enabled (> 0)
        if ($trailingStopPct > 0) {
            $currentHighWatermark = (float) ($openPosition->trailing_stop_price ?? $openPrice);

            // Update high watermark if price moved up
            if ($currentPrice > $currentHighWatermark) {
                $openPosition->update(['trailing_stop_price' => $currentPrice]);
                $currentHighWatermark = $currentPrice;
                Log::info("[{$this->symbol}] Trailing high watermark updated to {$currentPrice}");
            }

            // Only activate trailing stop once we are at least breakeven
            if ($currentHighWatermark > $openPrice) {
                $trailingStopPrice = $currentHighWatermark * (1 - $trailingStopPct / 100);

                if ($currentPrice <= $trailingStopPrice) {
                    $this->closePosition($openPosition, $record, $profitPct, 'Trailing Stop');
                    return;
                }
            }
        }

        // ── 3) Dispatch signal checker for indicator-based exits ──────────
        // (profit target and sell-signal logic lives in CheckRecordsSendAlertJob)
        CheckRecordsSendAlertJob::dispatch($this->symbol);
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

    protected function liquidatePosition(Position $position, Record $record, float $profit): void
    {
        $feePercentage = (float) config('bitmosis.fee_percentage', 0.05);
        $netProfit = $profit - ($profit * $feePercentage / 100);

        $position->update([
            'status'               => 'liquidated',
            'liquidated_record_id' => $record->id,
            'profit'               => $profit,
            'net_profit'           => $netProfit,
        ]);

        $currentPrice = (float) $record->price;
        Log::info("[{$this->symbol}] Position LIQUIDATED (Hard Stop) at record {$record->id}. Loss: {$profit}%, Net Profit: {$netProfit}%");

        $msg = __('bitmosis.position_liquidated') . ': ' . $this->symbol . PHP_EOL .
               __('bitmosis.price') . ': ' . $this->faNum(number_format($currentPrice, 0, '.', '')) . PHP_EOL .
               __('bitmosis.profit') . ': ' . $this->faNum(round($profit, 2)) . '٪' . PHP_EOL .
               __('bitmosis.net_profit') . ': ' . $this->faNum(round($netProfit, 2)) . '٪';
        SendNotificationJob::dispatch($msg);
    }
}
