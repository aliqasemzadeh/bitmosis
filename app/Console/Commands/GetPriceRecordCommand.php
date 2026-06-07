<?php

namespace App\Console\Commands;

use App\Jobs\GetPriceRecordJob;
use App\Models\Symbol;
use Illuminate\Console\Command;

class GetPriceRecordCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:get-price-record-command';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Get price records for all symbols';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $symbols = Symbol::all();

        foreach ($symbols as $symbol) {
            GetPriceRecordJob::dispatch($symbol->symbol);
        }

        $this->info('GetPriceRecordJob dispatched for all symbols.');
    }
}
