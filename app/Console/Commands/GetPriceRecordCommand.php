<?php

namespace App\Console\Commands;

use App\Jobs\GetPriceRecordJob;
use App\Models\Symbol;
use App\Traits\SetsFaLocale;
use Illuminate\Console\Command;

class GetPriceRecordCommand extends Command
{
    use SetsFaLocale;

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
        $this->setFaLocale();

        $symbols = Symbol::all();

        foreach ($symbols as $symbol) {
            GetPriceRecordJob::dispatch($symbol->symbol);
        }

        $this->info('GetPriceRecordJob dispatched for all symbols.');
    }
}
