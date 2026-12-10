<?php

namespace App\Jobs\Notification;

use App\Traits\SetsFaLocale;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SendSmsMessageJob implements ShouldQueue
{
    use Queueable, SetsFaLocale;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $text,
        public string $mobile
    )
    {
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $this->setFaLocale();

        [$originalMobile, $normalizedMobile] = $this->normalizeIranMobile($this->mobile);

        $this->sendViaSrscrm($normalizedMobile, $this->text, $originalMobile);
    }

    /**
     * Normalize Iranian mobile to start with 98 while preserving original.
     * Returns [original, normalized].
     */
    private function normalizeIranMobile(string $mobile): array
    {
        $original = trim($mobile);

        // Remove spaces, dashes and plus sign
        $m = preg_replace('/[^0-9+]/', '', $original) ?? $original;

        // Convert leading +98 to 98
        if (str_starts_with($m, '+98')) {
            $m = substr($m, 1); // remove +
        }

        // If starts with 0, replace with 98
        if (str_starts_with($m, '0')) {
            $m = '98'.substr($m, 1);
        }

        // If already starts with 98, keep
        if (str_starts_with($m, '98')) {
            return [$original, $m];
        }

        // If starts with 9 and looks like 9xxxxxxxxx, prepend 98
        if (str_starts_with($m, '9') && strlen($m) >= 10) {
            $m = '98'.$m;
        }

        return [$original, $m];
    }

    /**
     * Send SMS via پنل پیامک ستارگان (srscrm.ir).
     */
    private function sendViaSrscrm(string $normalizedTo, string $text, string $originalTo): void
    {
        try {
            $options = ['verify' => false];

            if (config('sms.proxy.enabled')) {
                $options['proxy'] = config('sms.proxy.url');
            }

            $response = Http::withoutVerifying()
                ->withOptions($options)
                ->withToken((string) config('sms.token'))
                ->acceptJson()
                ->asJson()
                ->post((string) config('sms.url'), [
                    'to' => $normalizedTo,
                    'message' => $text.PHP_EOL.'لغو۱۱',
                    'gateway' => (string) config('sms.name'),
                ]);

            $body = $response->json() ?? [];

            Log::info('SMS send attempt via srscrm', [
                'to' => $normalizedTo,
                'original' => $originalTo,
                'message' => $text,
                'http_status' => $response->status(),
                'response' => $body,
            ]);

            if (! ($body['ok'] ?? false)) {
                Log::error('Send SMS Error: '.($body['message'] ?? 'unknown error'), [
                    'code' => $body['code'] ?? null,
                    'http_status' => $response->status(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('Failed to send SMS: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }
}
