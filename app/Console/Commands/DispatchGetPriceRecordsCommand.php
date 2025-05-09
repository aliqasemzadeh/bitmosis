<?php

namespace App\Console\Commands;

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
        dispatch(new \App\Jobs\GetPriceRecordJob($this->argument('symbol')));
        dispatch(new \App\Jobs\GetPriceRecordJob('ATONE'));
        dispatch(new \App\Jobs\GetPriceRecordJob('ATOM'));
        dispatch(new \App\Jobs\GetPriceRecordJob('OSMO'));
        dispatch(new \App\Jobs\GetPriceRecordJob('TIA'));
        dispatch(new \App\Jobs\GetPriceRecordJob('ETH'));
    }
}
