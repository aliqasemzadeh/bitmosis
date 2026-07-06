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

        Flux::toast(__('lms.update_started'));
    }
};
?>

<div>
    <x-slot name="title">{{ __('lms.settings') }} - {{ config('app.name') }}</x-slot>

    <div class="space-y-6">
        <flux:breadcrumbs>
            <flux:breadcrumbs.item href="{{ route('home') }}" icon="home" />
            <flux:breadcrumbs.item>{{ __('lms.settings') }}</flux:breadcrumbs.item>
        </flux:breadcrumbs>

        <div class="flex items-center justify-between">
            <flux:heading size="xl">{{ __('lms.settings') }}</flux:heading>
        </div>

        <flux:card>
            <div class="space-y-4">
                <flux:heading size="lg">{{ __('lms.update_project') }}</flux:heading>

                <flux:callout icon="info" variant="secondary" inline>
                    <flux:callout.heading>{{ __('lms.update_description') }}</flux:callout.heading>
                </flux:callout>

                <div class="flex justify-start">
                    <flux:tooltip content="{{ __('lms.update_project') }}">
                        <flux:button
                            variant="primary"
                            color="orange"
                            icon="refresh-cw"
                            wire:click="updateProject"
                            wire:confirm="{{ __('lms.are_you_sure') }}"
                        >
                            {{ __('lms.update_project') }}
                        </flux:button>
                    </flux:tooltip>
                </div>
            </div>
        </flux:card>
    </div>
</div>
