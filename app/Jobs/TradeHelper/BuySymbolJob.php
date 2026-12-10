<?php

namespace App\Jobs\TradeHelper;

use App\Models\Position;
use App\Services\Osmosis\OsmosisSwapService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class BuySymbolJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 180;

    public function __construct(public int $positionId)
    {
        //
    }

    public function handle(OsmosisSwapService $swapService): void
    {
        if (! config('bitmosis.auto_trade.enabled')) {
            return;
        }

        $position = Position::query()->find($this->positionId);

        if (! $position || $position->status !== 'open') {
            return;
        }

        if (filled($position->buy_tx_hash)) {
            return;
        }

        $lock = Cache::lock('osmosis-trade', 180);

        if (! $lock->get()) {
            $this->release(15);

            return;
        }

        try {
            $result = $swapService->swap('buy');

            $position->update([
                'buy_tx_hash' => $result['txHash'] ?? null,
                'trade_amount_in' => $result['amountIn'] ?? null,
                'trade_amount_out' => $result['amountOutEstimated'] ?? null,
            ]);
        } catch (Throwable $e) {
            Log::error('BuySymbolJob failed', [
                'position_id' => $this->positionId,
                'message' => $e->getMessage(),
            ]);

            throw $e;
        } finally {
            $lock->release();
        }
    }
}
