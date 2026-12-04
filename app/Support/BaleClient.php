<?php

namespace App\Support;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BaleClient
{
    public static function request(string $method, array $payload = []): ?Response
    {
        $token = config('bale.token');

        if (! $token) {
            Log::warning('Bale token is missing.');

            return null;
        }

        $options = ['verify' => false];

        if (config('bale.proxy.enabled')) {
            $options['proxy'] = config('bale.proxy.url');
        }

        try {
            return Http::withoutVerifying()
                ->withOptions($options)
                ->asJson()
                ->post("https://tapi.bale.ai/bot{$token}/{$method}", $payload);
        } catch (\Throwable $e) {
            Log::error('Bale API request failed: '.$e->getMessage());

            return null;
        }
    }

    public static function sendMessage(string|int $chatId, string $text): ?Response
    {
        return static::request('sendMessage', [
            'chat_id' => $chatId,
            'text' => $text,
        ]);
    }

    public static function webhookUrl(?string $override = null): ?string
    {
        if (filled($override)) {
            return $override;
        }

        if (filled(config('bale.webhook_url'))) {
            return (string) config('bale.webhook_url');
        }

        $secret = config('bale.webhook_secret');

        if (! $secret) {
            return null;
        }

        $base = rtrim((string) config('app.url'), '/');
        $base = preg_replace('#^http://#i', 'https://', $base) ?: $base;

        return $base.'/api/webhooks/bale/'.$secret;
    }

    public static function setWebhook(?string $url = null): ?Response
    {
        $webhookUrl = static::webhookUrl($url);

        if (! $webhookUrl) {
            Log::warning('Bale webhook URL could not be resolved.');

            return null;
        }

        return static::request('setWebhook', [
            'url' => $webhookUrl,
        ]);
    }
}
