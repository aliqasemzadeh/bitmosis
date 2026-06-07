<?php

namespace App\Console\Commands;

use App\Jobs\SendNotificationJob;
use Illuminate\Console\Command;

class SendTestNotificationCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-test-notification {message=Test Message}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send a test notification through all active channels';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $message = $this->argument('message');

        $this->info("Dispatching test notification: {$message}");

        SendNotificationJob::dispatch($message);

        $this->info('Test notification dispatched.');
    }
}
