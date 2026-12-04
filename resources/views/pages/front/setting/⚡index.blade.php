<?php

use App\Jobs\UpdateProjectJob;
use Flux\Flux;
use Illuminate\Support\Facades\Artisan;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('components.layouts.app')] class extends Component
{
    public function updateProject()
    {
        UpdateProjectJob::dispatch();

        Flux::toast(__('bitmosis.update_started'));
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
