<?php

namespace App\Jobs;

use App\Models\Record;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GetPriceRecordJob implements ShouldQueue
{
    use Queueable;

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
        try {
            $data = Http::get("https://public-osmosis-api.numia.xyz/tokens/v2/" . $this->symbol)->json();

            $record = new Record();
            $record->symbol = $this->symbol;
            $record->price = $data[1]['price'];
            $record->save();

        } catch (\Exception $e) {
            Log::error($e->getMessage());
        }

        dispatch(new CheckRecordsSendAlertJob($this->symbol));
    }
}
