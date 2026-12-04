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

    public static function sendMessage(string|int $chatId, string $text): void
    {
        static::request('sendMessage', [
            'chat_id' => $chatId,
            'text' => $text,
        ]);
    }

    public static function setWebhook(string $url): ?Response
    {
        return static::request('setWebhook', [
            'url' => $url,
        ]);
    }
}
