<?php

namespace App\Console\Commands;

use App\Jobs\CheckRecordsSendAlertJob;
use App\Models\Symbol;
use App\Traits\SetsFaLocale;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:check-records-send-alert-command {symbol?}')]
#[Description('Check records and send alerts for symbols')]
class CheckRecordsSendAlertCommand extends Command
{
    use SetsFaLocale;

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->setFaLocale();

        $symbolName = $this->argument('symbol');

        if ($symbolName) {
            CheckRecordsSendAlertJob::dispatch($symbolName);
            $this->info("CheckRecordsSendAlertJob dispatched for symbol: {$symbolName}");
        } else {
            $symbols = \App\Models\Symbol::where('status', 'active')->get();
            foreach ($symbols as $symbol) {
                CheckRecordsSendAlertJob::dispatch($symbol->symbol);
            }
            $this->info('CheckRecordsSendAlertJob dispatched for active symbols.');
        }
    }
}
