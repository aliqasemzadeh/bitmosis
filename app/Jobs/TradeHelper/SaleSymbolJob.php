<?php

namespace App\Jobs\TradeHelper;

use App\Models\Position;
use App\Services\Osmosis\OsmosisSwapService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class SaleSymbolJob implements ShouldQueue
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

        if (! $position) {
            return;
        }

        if (! in_array($position->status, ['close', 'liquidated'], true)) {
            return;
        }

        if (filled($position->sell_tx_hash)) {
            return;
        }

        $lock = Cache::lock('osmosis-trade', 180);

        if (! $lock->get()) {
            $this->release(15);

            return;
        }

        try {
            Log::channel('swap')->info('جزئیات swap', [
                'stage' => 'sell_job_started',
                'position_id' => $this->positionId,
            ]);

            $result = $swapService->swap('sell');

            $position->update([
                'sell_tx_hash' => $result['txHash'] ?? null,
                'sell_amount_in' => $result['amountIn'] ?? null,
                'sell_amount_out' => $result['amountOutEstimated'] ?? null,
            ]);

            Log::channel('swap')->info('جزئیات swap', [
                'stage' => 'sell_job_completed',
                'position_id' => $this->positionId,
                'result' => $result,
            ]);
        } catch (Throwable $e) {
            Log::channel('swap')->error('جزئیات swap', [
                'stage' => 'sell_job_failed',
                'position_id' => $this->positionId,
                'message' => $e->getMessage(),
            ]);

            throw $e;
        } finally {
            $lock->release();
        }
    }
}
