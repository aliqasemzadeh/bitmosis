<?php

namespace App\Console\Commands;

use App\Models\Symbol;
use Illuminate\Console\Command;

class DispatchGetPriceRecordsCommand extends Command
{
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
        $symbols = Symbol::all();
        foreach ($symbols as $symbol) {
            dispatch(new \App\Jobs\GetPriceRecordJob($symbol->symbol));
        }
    }
}
