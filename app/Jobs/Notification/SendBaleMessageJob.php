<?php

namespace App\Jobs\Notification;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendBaleMessageJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $message,
        public string $user
    )
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $token = config('bale.token');
        $chatId = $this->user;

        if (!$token || !$chatId) {
            return;
        }

        try {

            \Illuminate\Support\Facades\Http::withoutVerifying()->withOptions(["verify"=>false])->post("https://tapi.bale.ai/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $this->message,
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Failed to send message to Bale: '.$e->getMessage());
        }

    }
}
