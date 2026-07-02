<?php

namespace App\Jobs\Notification;

use App\Traits\SetsFaLocale;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendTelegramMessageJob implements ShouldQueue
{
    use Queueable, SetsFaLocale;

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
        $this->setFaLocale();

        $token = config('telegram.token');
        $url = "https://api.telegram.org/bot{$token}/sendMessage";

        try {
            $pendingRequest = Http::accept('application/json')
                ->timeout(30)
                ->withoutVerifying();

            if (config('telegram.proxy.enabled')) {
                $pendingRequest->withOptions([
                    'proxy' => config('telegram.proxy.url'),
                ]);
            }

            $response = $pendingRequest->post($url, [
                'chat_id' => $this->user,
                'text' => $this->message,
                'parse_mode' => 'HTML'
            ]);

            if (!$response->successful()) {
                Log::error("Telegram error (" . $response->status() . "): " . $response->body());
            }
        } catch (\Exception $e) {
            Log::error("SendTelegramMessageJob Failed: " . $e->getMessage());
        }
    }
}
