<?php

namespace App\Jobs\TradeHelper;

use App\Services\Osmosis\OsmosisSwapService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class TestOsmosisSwapJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 360;

    public function __construct(
        public string $amountUsdc = '1000000',
    ) {
        //
    }

    public function handle(OsmosisSwapService $swapService): void
    {
        if (! config('bitmosis.auto_trade.enabled')) {
            Log::channel('swap')->warning('جزئیات swap', [
                'stage' => 'test_skipped',
                'error' => 'auto_trade_disabled',
            ]);

            return;
        }

        $lock = Cache::lock('osmosis-trade', 360);

        if (! $lock->get()) {
            Log::channel('swap')->warning('جزئیات swap', [
                'stage' => 'test_lock_busy',
                'amountUsdc' => $this->amountUsdc,
            ]);

            $this->release(15);

            return;
        }

        try {
            Log::channel('swap')->info('جزئیات swap', [
                'stage' => 'test_started',
                'amountUsdc' => $this->amountUsdc,
                'message' => 'Buying ~$1 BTC then selling it back',
            ]);

            $buy = $swapService->swap('buy', $this->amountUsdc);

            Log::channel('swap')->info('جزئیات swap', [
                'stage' => 'test_buy_done',
                'buy' => $buy,
            ]);

            $sellAmount = $buy['amountOutEstimated'] ?? null;

            $sell = $swapService->swap('sell', $sellAmount);

            Log::channel('swap')->info('جزئیات swap', [
                'stage' => 'test_completed',
                'buy' => $buy,
                'sell' => $sell,
            ]);
        } catch (Throwable $e) {
            Log::channel('swap')->error('جزئیات swap', [
                'stage' => 'test_failed',
                'amountUsdc' => $this->amountUsdc,
                'message' => $e->getMessage(),
            ]);

            throw $e;
        } finally {
            $lock->release();
        }
    }
}
