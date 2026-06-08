<?php

namespace App\Jobs\Notification;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendTelegramMessageJob implements ShouldQueue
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
        $url = "https://api.telegram.org/bot".config('telegram.token')."/sendMessage?chat_id=".$this->user;
        try{
            $pendingRequest = Http::accept('application/json')->withoutVerifying();

            if (config('telegram.proxy.enabled')) {
                $pendingRequest->withOptions([
                    'proxy' => config('telegram.proxy.url'),
                ]);
            }

            $response = $pendingRequest->post($url, ['chat_id' => $this->user, 'text' => $this->message]);
            if(!$response->successful()) {
                Log::error("Telegram error:".$response->getBody());
            }
        } catch (\Exception $e) {
            Log::error("SendTelegramMessageJob:".$e->getMessage());
        }
    }
}
