<?php

namespace App\Console\Commands;

use App\Jobs\GetPriceRecordJob;
use App\Models\Symbol;
use App\Traits\SetsFaLocale;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:get-price-record-command')]
#[Description('Get price records for all symbols')]
class GetPriceRecordCommand extends Command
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
            GetPriceRecordJob::dispatch($symbol->symbol);
        }

        $this->info('GetPriceRecordJob dispatched for all symbols.');
    }
}
