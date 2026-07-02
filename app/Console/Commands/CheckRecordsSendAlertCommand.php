<?php

namespace App\Console\Commands;

use App\Jobs\CheckRecordsSendAlertJob;
use App\Models\Symbol;
use App\Traits\SetsFaLocale;
use Illuminate\Console\Command;

class CheckRecordsSendAlertCommand extends Command
{
    use SetsFaLocale;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:check {symbol?}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check records and send alerts for symbols';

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
