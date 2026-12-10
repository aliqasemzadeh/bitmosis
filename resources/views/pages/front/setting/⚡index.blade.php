<?php

use App\Jobs\TradeHelper\TestOsmosisSwapJob;
use App\Jobs\UpdateProjectJob;
use App\Support\BaleClient;
use Flux\Flux;
use Illuminate\Support\Facades\Artisan;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('components.layouts.app')] class extends Component
{
    public function updateProject()
    {
        UpdateProjectJob::dispatch();

        Flux::toast(__('bitmosis.update_started'));
    }

    public function testOsmosisSwap(): void
    {
        if (! config('bitmosis.auto_trade.enabled')) {
            Flux::toast(text: __('bitmosis.swap_test_disabled'), variant: 'danger');

            return;
        }

        $amount = (string) config('bitmosis.auto_trade.test_amount_usdc', '1000000');

        TestOsmosisSwapJob::dispatch($amount);

        Flux::toast(__('bitmosis.swap_test_started'));
    }

    public function restartQueue()
    {
        Artisan::call('queue:restart');

        Flux::toast(__('bitmosis.queue_restarted'));
    }

    public function restartSchedule()
    {
        Artisan::call('schedule:clear-cache');

        Flux::toast(__('bitmosis.schedule_cleared'));
    }

    public function clearView()
    {
        Artisan::call('view:clear');

        Flux::toast(__('bitmosis.view_cache_cleared'));
    }

    public function clearRoute()
    {
        Artisan::call('route:clear');

        Flux::toast(__('bitmosis.route_cache_cleared'));
    }

    #[Computed]
    public function baleWebhookUrl(): ?string
    {
        return BaleClient::webhookUrl();
    }

    public function setBaleWebhook(): void
    {
        if (! config('bale.token') || ! $this->baleWebhookUrl) {
            Flux::toast(text: __('bitmosis.bale_webhook_missing_config'), variant: 'danger');

            return;
        }

        $response = BaleClient::setWebhook($this->baleWebhookUrl);

        if (! $response) {
            Flux::toast(text: __('bitmosis.bale_webhook_failed'), variant: 'danger');

            return;
        }

        $body = $response->json() ?? [];

        if (! ($body['ok'] ?? false)) {
            Flux::toast(
                text: __('bitmosis.bale_webhook_failed').': '.($body['description'] ?? $response->body()),
                variant: 'danger',
            );

            return;
        }

        Flux::toast(__('bitmosis.bale_webhook_success'));
    }
};
?>

<div>
    <x-slot name="title">{{ __('bitmosis.system_settings') }} - {{ config('app.name') }}</x-slot>

    <div class="space-y-6">
        <flux:breadcrumbs>
            <flux:breadcrumbs.item href="{{ route('home') }}" icon="home" />
            <flux:breadcrumbs.item>{{ __('bitmosis.system_settings') }}</flux:breadcrumbs.item>
        </flux:breadcrumbs>

        <div class="flex items-center justify-between">
            <flux:heading size="xl">{{ __('bitmosis.system_settings') }}</flux:heading>
        </div>

        <flux:card>
            <div class="space-y-4">
                <flux:heading size="lg">{{ __('bitmosis.update_project') }}</flux:heading>

                <flux:callout icon="info" variant="secondary" inline>
                    <flux:callout.heading>{{ __('bitmosis.update_description') }}</flux:callout.heading>
                </flux:callout>

                <div class="flex justify-start">
                    <flux:tooltip content="{{ __('bitmosis.update_project') }}">
                        <flux:button
                            variant="primary"
                            color="orange"
                            icon="refresh-cw"
                            wire:click="updateProject"
                            wire:confirm="{{ __('bitmosis.are_you_sure') }}"
                        >
                            {{ __('bitmosis.update_project') }}
                        </flux:button>
                    </flux:tooltip>
                </div>
            </div>
        </flux:card>

        <flux:card>
            <div class="space-y-4">
                <flux:heading size="lg">{{ __('bitmosis.bale_webhook') }}</flux:heading>

                <flux:callout icon="info" variant="secondary" inline>
                    <flux:callout.heading>{{ __('bitmosis.bale_webhook_description') }}</flux:callout.heading>
                </flux:callout>

                @if ($this->baleWebhookUrl)
                    <div class="space-y-1">
                        <flux:text class="font-medium">{{ __('bitmosis.bale_webhook_url') }}</flux:text>
                        <flux:text class="break-all font-mono text-sm">{{ $this->baleWebhookUrl }}</flux:text>
                    </div>
                @endif

                <flux:tooltip content="{{ __('bitmosis.bale_set_webhook') }}">
                    <flux:button
                        variant="primary"
                        color="teal"
                        icon="webhook"
                        wire:click="setBaleWebhook"
                        wire:confirm="{{ __('bitmosis.are_you_sure') }}"
                        class="w-full"
                    >
                        {{ __('bitmosis.bale_set_webhook') }}
                    </flux:button>
                </flux:tooltip>
            </div>
        </flux:card>

        <flux:card>
            <div class="space-y-4">
                <flux:heading size="lg">{{ __('bitmosis.swap_test') }}</flux:heading>

                <flux:callout icon="info" variant="secondary" inline>
                    <flux:callout.heading>{{ __('bitmosis.swap_test_description') }}</flux:callout.heading>
                </flux:callout>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <flux:tooltip content="{{ __('bitmosis.swap_test') }}">
                        <flux:button
                            variant="primary"
                            color="emerald"
                            icon="arrow-left-right"
                            wire:click="testOsmosisSwap"
                            wire:confirm="{{ __('bitmosis.swap_test_confirm') }}"
                            class="w-full"
                        >
                            {{ __('bitmosis.swap_test') }}
                        </flux:button>
                    </flux:tooltip>

                    <flux:tooltip content="{{ __('bitmosis.log_viewer') }}">
                        <flux:button
                            variant="primary"
                            color="sky"
                            icon="scroll-text"
                            href="{{ url('/log-viewer') }}"
                            target="_blank"
                            class="w-full"
                        >
                            {{ __('bitmosis.log_viewer') }}
                        </flux:button>
                    </flux:tooltip>
                </div>
            </div>
        </flux:card>

        <flux:card>
            <div class="space-y-4">
                <flux:heading size="lg">{{ __('bitmosis.system_management') }}</flux:heading>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <flux:tooltip content="{{ __('bitmosis.restart_queue') }}">
                        <flux:button
                            variant="primary"
                            color="zinc"
                            icon="refresh-cw"
                            wire:click="restartQueue"
                            wire:confirm="{{ __('bitmosis.are_you_sure') }}"
                            class="w-full"
                        >
                            {{ __('bitmosis.restart_queue') }}
                        </flux:button>
                    </flux:tooltip>

                    <flux:tooltip content="{{ __('bitmosis.restart_schedule') }}">
                        <flux:button
                            variant="primary"
                            color="zinc"
                            icon="calendar"
                            wire:click="restartSchedule"
                            wire:confirm="{{ __('bitmosis.are_you_sure') }}"
                            class="w-full"
                        >
                            {{ __('bitmosis.restart_schedule') }}
                        </flux:button>
                    </flux:tooltip>

                    <flux:tooltip content="{{ __('bitmosis.clear_view_cache') }}">
                        <flux:button
                            variant="primary"
                            color="zinc"
                            icon="eye"
                            wire:click="clearView"
                            wire:confirm="{{ __('bitmosis.are_you_sure') }}"
                            class="w-full"
                        >
                            {{ __('bitmosis.clear_view_cache') }}
                        </flux:button>
                    </flux:tooltip>

                    <flux:tooltip content="{{ __('bitmosis.clear_route_cache') }}">
                        <flux:button
                            variant="primary"
                            color="zinc"
                            icon="route"
                            wire:click="clearRoute"
                            wire:confirm="{{ __('bitmosis.are_you_sure') }}"
                            class="w-full"
                        >
                            {{ __('bitmosis.clear_route_cache') }}
                        </flux:button>
                    </flux:tooltip>
                </div>
            </div>
        </flux:card>
    </div>
</div>
