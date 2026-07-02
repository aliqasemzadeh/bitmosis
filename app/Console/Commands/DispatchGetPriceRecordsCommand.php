<?php

namespace App\Console\Commands;

use App\Models\Symbol;
use App\Traits\SetsFaLocale;
use Illuminate\Console\Command;

class DispatchGetPriceRecordsCommand extends Command
{
    use SetsFaLocale;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:dispatch-get-price-records-command {symbol=BTC}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->setFaLocale();

        $symbols = Symbol::all();
        foreach ($symbols as $symbol) {
            \App\Jobs\GetPriceRecordJob::dispatch($symbol->symbol);
        }
    }
}
