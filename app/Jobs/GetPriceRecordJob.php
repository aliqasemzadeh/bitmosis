<?php

namespace App\Jobs;

use App\Models\Record;
use App\Models\Symbol;
use App\Traits\SetsFaLocale;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Jobs\CheckRecordsSendAlertJob;
use App\Models\Position;
use App\Jobs\SendNotificationJob;

class GetPriceRecordJob implements ShouldQueue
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
        try {
            $pendingRequest = Http::withoutVerifying();

            if (config('bitmosis.price_proxy.enabled')) {
                $pendingRequest->withOptions([
                    'proxy' => config('bitmosis.price_proxy.url'),
                ]);
            }

            $data = $pendingRequest->get("https://public-osmosis-api.numia.xyz/tokens/v2/" . $this->symbol)->json();

            $record = new Record();
            $record->symbol = $this->symbol;
            $record->price = $data[$symbol->row_number]['price'];
            $record->save();

            $this->handleClosePosition($record);

        } catch (\Exception $e) {
            Log::error("GetPriceRecordJob:" . $e->getMessage());
        }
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

        // Strong fall detection for liquidation
        $recentRecords = Record::where('symbol', $this->symbol)
            ->latest('id')
            ->take(5)
            ->get();

        $isStrongFall = false;
        if ($recentRecords->count() >= 5) {
            $isStrongFall = true;
            bcscale(8);
            for ($i = 0; $i < $recentRecords->count() - 1; $i++) {
                $current = $recentRecords->get($i)->price;
                $next = $recentRecords->get($i + 1)->price;
                if (bccomp((string)$current, (string)$next) >= 0) {
                    $isStrongFall = false;
                    break;
                }
            }
        }

        if ($isStrongFall || $openPosition->current_profit <= -5) {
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
