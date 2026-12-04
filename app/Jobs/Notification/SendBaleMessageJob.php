<?php

namespace App\Jobs\Notification;

use App\Support\BaleClient;
use App\Traits\SetsFaLocale;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SendBaleMessageJob implements ShouldQueue
{
    use Queueable, SetsFaLocale;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $message,
        public string $user
    ) {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $this->setFaLocale();

        if (! config('bale.token') || ! $this->user) {
            return;
        }

        try {
            BaleClient::sendMessage($this->user, $this->message);
        } catch (\Throwable $e) {
            Log::error('Failed to send message to Bale: '.$e->getMessage());
        }
    }
}
