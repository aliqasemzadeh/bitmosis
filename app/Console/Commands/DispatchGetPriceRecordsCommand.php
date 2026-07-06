<?php

namespace App\Console\Commands;

use App\Models\Symbol;
use App\Traits\SetsFaLocale;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:dispatch-get-price-records-command {symbol=BTC}')]
#[Description('Command description')]
class DispatchGetPriceRecordsCommand extends Command
{
    use SetsFaLocale;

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
