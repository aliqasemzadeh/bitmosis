<?php

use App\Models\Record;
use App\Models\Symbol;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('components.layouts.app')] class extends Component
{
    use WithPagination;

    public Symbol $symbolModel;

    public $fromDate;

    public $fromTime = '00:00';

    public $toDate;

    public $toTime = '23:59';

    public function mount($symbol = null)
    {
        $symbolName = $symbol ?: 'BTC';
        $symbolModel = Symbol::where('symbol', $symbolName)->first();

        if (! $symbolModel && $symbolName !== 'BTC') {
            $symbolModel = Symbol::where('symbol', 'BTC')->first();
        }

        if (! $symbolModel) {
            return redirect()->route('symbol.index');
        }

        $this->symbolModel = $symbolModel;
        $this->fromDate = now()->subDays(7)->format('Y-m-d');
        $this->toDate = now()->format('Y-m-d');
    }

    public function filter()
    {
        $this->resetPage();
    }

    #[Computed]
    public function records()
    {
        $query = Record::where('symbol', $this->symbolModel->symbol);

        if ($this->fromDate) {
            $from = Carbon::parse($this->fromDate.' '.$this->fromTime);
            $query->where('created_at', '>=', $from);
        }

        if ($this->toDate) {
            $to = Carbon::parse($this->toDate.' '.$this->toTime);
            $query->where('created_at', '<=', $to);
        }

        return $query->latest()->paginate(config('bitmosis.per_page'));
    }
};
?>

<div class="p-6">
    <x-slot name="title">{{ __('bitmosis.symbol_records') }} - {{ config('app.name') }}</x-slot>

    <div class="space-y-6">
        <flux:breadcrumbs>
            <flux:breadcrumbs.item href="{{ route('home') }}" icon="home" />
            <flux:breadcrumbs.item href="{{ route('symbol.index') }}">{{ __('bitmosis.symbols') }}</flux:breadcrumbs.item>
            <flux:breadcrumbs.item>{{ __('bitmosis.symbol_records') }}</flux:breadcrumbs.item>
        </flux:breadcrumbs>

        <div class="relative w-full">
            <div class="flex justify-between items-center">
                <div>
                    <flux:heading size="xl" level="1">{{ __('bitmosis.symbol_records') }}: {{ $symbolModel->title }} ({{ $symbolModel->symbol }})</flux:heading>
                    <flux:subheading size="lg" class="mb-6">{{ __('View historical price records for this symbol.') }}</flux:subheading>
                </div>
                <flux:button variant="ghost" icon="chevron-left" href="{{ route('symbol.index') }}">{{ __('Back to Symbols') }}</flux:button>
            </div>
            <flux:separator variant="subtle" />
        </div>
    </div>

    <flux:card class="mb-6">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
            <flux:field>
                <flux:label>{{ __('bitmosis.from_date') }}</flux:label>
                <flux:date-picker wire:model="fromDate" selectable-header />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('bitmosis.from_time') }}</flux:label>
                <flux:time-picker wire:model="fromTime" selectable-header />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('bitmosis.to_date') }}</flux:label>
                <flux:date-picker wire:model="toDate" selectable-header />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('bitmosis.to_time') }}</flux:label>
                <flux:time-picker wire:model="toTime" selectable-header />
            </flux:field>

            <flux:button variant="primary" color="teal" icon="funnel" wire:click="filter" class="w-full">
                {{ __('bitmosis.filter') }}
            </flux:button>
        </div>
    </flux:card>

    <flux:table :paginate="$this->records">
        <flux:table.columns>
            <flux:table.column>{{ __('Price') }}</flux:table.column>
            <flux:table.column>{{ __('Date') }}</flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @foreach ($this->records as $record)
                <flux:table.row :key="$record->id">
                    <flux:table.cell class="font-medium text-zinc-800 dark:text-white">
                        {{ number_format($record->price, 2) }}
                    </flux:table.cell>

                    <flux:table.cell class="whitespace-nowrap">
                        {{ $record->created_at->format('Y-m-d H:i:s') }}
                    </flux:table.cell>
                </flux:table.row>
            @endforeach
        </flux:table.rows>
    </flux:table>
</div>
