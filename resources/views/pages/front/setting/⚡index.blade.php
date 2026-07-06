<?php

use App\Jobs\UpdateProjectJob;
use Flux\Flux;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('components.layouts.app')] class extends Component
{
    public function updateProject()
    {
        UpdateProjectJob::dispatch();

        Flux::toast(__('bitmosis.update_started'));
    }
};
?>

<div>
    <x-slot name="title">{{ __('bitmosis.settings') }} - {{ config('app.name') }}</x-slot>

    <div class="space-y-6">
        <flux:breadcrumbs>
            <flux:breadcrumbs.item href="{{ route('home') }}" icon="home" />
            <flux:breadcrumbs.item>{{ __('bitmosis.settings') }}</flux:breadcrumbs.item>
        </flux:breadcrumbs>

        <div class="flex items-center justify-between">
            <flux:heading size="xl">{{ __('bitmosis.settings') }}</flux:heading>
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
    </div>
</div>
