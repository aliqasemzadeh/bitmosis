<?php

use App\Models\Symbol;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

new #[Layout('components.layouts.app')] class extends Component
{
    #[On('front.symbol.index.render')]
    public function refreshData()
    {
        unset($this->symbols);
    }

    #[Computed]
    public function symbols()
    {
        return Symbol::orderBy('row_number')->get();
    }
};
?>

<div>
    <x-slot name="title">{{ __('Symbols') }} - {{ config('app.name') }}</x-slot>

    <div class="relative mb-6 w-full">
        <div class="flex justify-between items-center">
            <div>
                <flux:heading size="xl" level="1">{{ __('Symbols') }}</flux:heading>
                <flux:subheading size="lg" class="mb-6">{{ __('Manage your trading symbols and assets.') }}</flux:subheading>
            </div>
            <flux:modal.trigger name="front.symbol.create.modal">
                <flux:button variant="primary">{{ __('Create Symbol') }}</flux:button>
            </flux:modal.trigger>
        </div>
        <flux:separator variant="subtle" />
    </div>
    <livewire:symbol.create />
    <livewire:symbol.edit />
    <flux:table>
        <flux:table.columns>
            <flux:table.column>{{ __('Title') }}</flux:table.column>
            <flux:table.column>{{ __('Code') }}</flux:table.column>
            <flux:table.column>{{ __('Price') }}</flux:table.column>
            <flux:table.column>{{ __('Status') }}</flux:table.column>
            <flux:table.column>{{ __('Actions') }}</flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @foreach($this->symbols as $symbol)
                <flux:table.row :key="$symbol->id">
                    <flux:table.cell class="flex items-center gap-3">
                        <flux:avatar circle size="xs" src="{{ $symbol->icon_url }}" />
                        {{ $symbol->title }}
                    </flux:table.cell>
                    <flux:table.cell variant="strong">{{ $symbol->symbol }}</flux:table.cell>
                    <flux:table.cell>{{ is_array($symbol->getLatestRecordWithCache()) ? 'N/A' : $symbol->getLatestRecordWithCache() }}</flux:table.cell>
                    <flux:table.cell>
                        @if($symbol->status === 'active')
                            <flux:badge size="sm" inset="top bottom" variant="lime">{{ __('Active') }}</flux:badge>
                        @else
                            <flux:badge size="sm" inset="top bottom" variant="zinc">{{ __('Inactive') }}</flux:badge>
                        @endif
                    </flux:table.cell>

                    <flux:table.cell>
                        <div class="flex gap-2">
                            <flux:tooltip content="{{ __('bitmosis.edit') }}">
                                <flux:modal.trigger name="front.symbol.edit.modal" wire:click="$dispatch('front.symbol.edit.assign-data', { id: {{ $symbol->id }} })">
                                    <flux:button variant="ghost" size="sm" icon="pencil" inset="top bottom" />
                                </flux:modal.trigger>
                            </flux:tooltip>
                            <flux:tooltip content="{{ __('bitmosis.records') }}">
                                <flux:button variant="ghost" href="{{ route('symbol.records', [$symbol->symbol]) }}" size="sm" icon="rows-4" inset="top bottom" />
                            </flux:tooltip>
                            <flux:tooltip content="{{ __('bitmosis.chart') }}">
                                <flux:button variant="ghost" href="{{ route('symbol.chart', [$symbol->symbol]) }}" size="sm" icon="chart-bar" inset="top bottom" />
                            </flux:tooltip>
                        </div>
                    </flux:table.cell>
                </flux:table.row>
            @endforeach
        </flux:table.rows>
    </flux:table>
</div>
