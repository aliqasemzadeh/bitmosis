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
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            $record = Http::get("https://public-osmosis-api.numia.xyz/tokens/v2/BTC")->json();
            Record::create([
                'symbol' => 'BTC',
                'price' => $record[1]['BTC']['price']
            ]);
        } catch (\Exception $e) {
            Log::error($e->getMessage());
        }

    }
}
