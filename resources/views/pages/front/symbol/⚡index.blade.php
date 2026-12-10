<?php

use App\Jobs\GetPriceRecordJob;
use App\Models\Symbol;
use Flux\Flux;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('components.layouts.app')] class extends Component
{
    use WithPagination;

    #[On('front.symbol.index.render')]
    public function refreshData()
    {
        unset($this->symbols);
    }

    public function getPrice(Symbol $symbol)
    {
        GetPriceRecordJob::dispatchSync($symbol->symbol);

        Cache::forget('symbol_latest_record_' . $symbol->symbol);
        unset($this->symbols);

        Flux::toast(__('bitmosis.price_fetched'));
    }

    public function getAllPrices()
    {
        foreach (Symbol::all() as $symbol) {
            GetPriceRecordJob::dispatchSync($symbol->symbol);
            Cache::forget('symbol_latest_record_' . $symbol->symbol);
        }

        unset($this->symbols);

        Flux::toast(__('bitmosis.prices_fetched'));
    }

    public function delete(Symbol $symbol)
    {
        $symbol->delete();
        $this->dispatch('front.symbol.index.render');
        Flux::toast(__('bitmosis.delete_success'));
    }

    #[Computed]
    public function symbols()
    {
        return Symbol::query()
            ->with('latestRecord')
            ->orderBy('row_number')
            ->paginate(config('bitmosis.per_page'));
    }
};
?>

<div>
    <x-slot name="title">{{ __('bitmosis.symbols') }} - {{ config('app.name') }}</x-slot>

    <div class="space-y-6">
        <flux:breadcrumbs>
            <flux:breadcrumbs.item href="{{ route('home') }}" icon="home" />
            <flux:breadcrumbs.item>{{ __('bitmosis.symbols') }}</flux:breadcrumbs.item>
        </flux:breadcrumbs>

        <div class="relative w-full">
            <div class="flex justify-between items-center">
                <div>
                    <flux:heading size="xl" level="1">{{ __('bitmosis.symbols') }}</flux:heading>
                    <flux:subheading size="lg" class="mb-6">{{ __('Manage your trading symbols and assets.') }}</flux:subheading>
                </div>
                <div class="flex gap-2">
                    <flux:tooltip content="{{ __('bitmosis.get_prices') }}">
                        <flux:button variant="primary" color="teal" icon="refresh-cw" wire:click="getAllPrices" wire:loading.attr="disabled">
                            {{ __('bitmosis.get_prices') }}
                        </flux:button>
                    </flux:tooltip>
                    <flux:modal.trigger name="front.symbol.create.modal">
                        <flux:button variant="primary">{{ __('Create Symbol') }}</flux:button>
                    </flux:modal.trigger>
                </div>
            </div>
            <flux:separator variant="subtle" />
        </div>
    </div>
    <livewire:symbol.create />
    <livewire:symbol.edit />
    <flux:table :paginate="$this->symbols">
        <flux:table.columns>
            <flux:table.column>{{ __('Title') }}</flux:table.column>
            <flux:table.column>{{ __('Code') }}</flux:table.column>
            <flux:table.column>{{ __('bitmosis.price') }}</flux:table.column>
            <flux:table.column>{{ __('bitmosis.last_price_update') }}</flux:table.column>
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
                        {{ $symbol->latestRecord?->created_at?->format('Y-m-d H:i') ?? '—' }}
                    </flux:table.cell>
                    <flux:table.cell>
                        @if($symbol->status === 'active')
                            <flux:badge size="sm" inset="top bottom" variant="lime">{{ __('Active') }}</flux:badge>
                        @else
                            <flux:badge size="sm" inset="top bottom" variant="zinc">{{ __('Inactive') }}</flux:badge>
                        @endif
                    </flux:table.cell>

                    <flux:table.cell>
                        <div class="flex gap-2">
                            <flux:tooltip content="{{ __('bitmosis.get_price') }}">
                                <flux:button size="xs" variant="primary" color="teal" icon="refresh-cw" icon:variant="outline" wire:click="getPrice({{ $symbol->id }})" wire:loading.attr="disabled" wire:target="getPrice({{ $symbol->id }})" />
                            </flux:tooltip>

                            <flux:tooltip content="{{ __('bitmosis.edit') }}">
                                <flux:modal.trigger name="front.symbol.edit.modal">
                                    <flux:button size="xs" variant="primary" color="blue" icon="pencil" icon:variant="outline" wire:click="$dispatch('front.symbol.edit.assign-data', { id: {{ $symbol->id }} })" />
                                </flux:modal.trigger>
                            </flux:tooltip>

                            <flux:tooltip content="{{ __('bitmosis.records') }}">
                                <flux:button size="xs" variant="primary" color="emerald" icon="rows-4" icon:variant="outline" href="{{ route('symbol.records', [$symbol->symbol]) }}" />
                            </flux:tooltip>

                            <flux:tooltip content="{{ __('bitmosis.chart') }}">
                                <flux:button size="xs" variant="primary" color="sky" icon="chart-bar" icon:variant="outline" href="{{ route('symbol.chart', [$symbol->symbol]) }}" />
                            </flux:tooltip>

                            <flux:tooltip content="{{ __('bitmosis.delete') }}">
                                <flux:button size="xs" variant="primary" color="red" icon="trash" icon:variant="outline" wire:click="delete({{ $symbol->id }})" wire:confirm="{{ __('bitmosis.are_you_sure') }}" />
                            </flux:tooltip>
                        </div>
                    </flux:table.cell>
                </flux:table.row>
            @endforeach
        </flux:table.rows>
    </flux:table>
</div>
