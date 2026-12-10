<?php

namespace App\Console\Commands;

use App\Support\BaleClient;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('bale:set-webhook {--url= : Override webhook URL}')]
#[Description('Register the Bale bot webhook URL')]
class SetBaleWebhookCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (! config('bale.token')) {
            $this->error('BALE_BOT_TOKEN is missing.');

            return self::FAILURE;
        }

        $url = BaleClient::webhookUrl($this->option('url') ?: null);

        if (! $url) {
            $this->error('BALE_WEBHOOK_SECRET or BALE_WEBHOOK_URL is missing.');

            return self::FAILURE;
        }

        $response = BaleClient::setWebhook($url);

        if (! $response) {
            $this->error('Failed to call Bale setWebhook.');

            return self::FAILURE;
        }

        $body = $response->json() ?? [];

        if (! ($body['ok'] ?? false)) {
            $this->error('Bale setWebhook failed: '.($body['description'] ?? $response->body()));

            return self::FAILURE;
        }

        $this->info('Webhook registered: '.$url);

        return self::SUCCESS;
    }
}
