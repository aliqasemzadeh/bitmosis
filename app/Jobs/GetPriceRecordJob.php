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

        } catch (\Exception $e) {
            Log::error("GetPriceRecordJob:" . $e->getMessage());
        }
    }
}
