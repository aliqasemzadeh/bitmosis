<?php

use App\Models\Record;
use App\Models\Symbol;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('components.layouts.app')] class extends Component
{
    public string $symbol;

    public Symbol $symbolModel;

    public $fromDate;

    public $fromTime = '00:00';

    public $toDate;

    public $toTime = '23:59';

    public function mount($symbol)
    {
        $this->symbol = $symbol;
        $this->symbolModel = Symbol::where('symbol', $this->symbol)->first();
        $now = now();
        $this->fromDate = $now->copy()->subDay()->format('Y-m-d');
        $this->fromTime = $now->copy()->subDay()->format('H:i');
        $this->toDate = $now->format('Y-m-d');
        $this->toTime = $now->format('H:i');
    }

    public function filter()
    {
        // Just trigger re-render
    }

    #[Computed]
    public function data()
    {
        $from = Carbon::parse($this->fromDate.' '.$this->fromTime);
        $to = Carbon::parse($this->toDate.' '.$this->toTime);

        $records = Record::where('symbol', $this->symbol)
            ->where('created_at', '>=', $from)
            ->where('created_at', '<=', $to)
            ->latest()
            ->get();

        $data = [];
        foreach ($records as $record) {
            $data[] = [
                'price' => $record->price,
                'created_at' => Carbon::make($record->created_at)->toString(),
            ];
        }

        return array_reverse($data);
    }
};
?>

<div>
    <x-slot name="title">{{ __('bitmosis.symbol_chart') }} - {{ config('app.name') }}</x-slot>

    <div class="space-y-6">
        <flux:breadcrumbs>
            <flux:breadcrumbs.item href="{{ route('home') }}" icon="home" />
            <flux:breadcrumbs.item href="{{ route('symbol.index') }}">{{ __('bitmosis.symbols') }}</flux:breadcrumbs.item>
            <flux:breadcrumbs.item>{{ __('bitmosis.symbol_chart') }}</flux:breadcrumbs.item>
        </flux:breadcrumbs>

        <div class="relative w-full">
            <flux:heading size="xl" level="1">{{ __('bitmosis.symbol') }} : {{ $symbolModel->title }} - ( {{ $symbolModel->getLatestRecordWithCache() }} )</flux:heading>
            <flux:subheading size="lg" class="mb-6">{{ __('You are viewing data chart.') }}</flux:subheading>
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

    <flux:chart :data="$this->data" class="aspect-3/1">
        <flux:chart.svg>
            <flux:chart.line field="price" class="text-pink-500 dark:text-pink-400" />

            <flux:chart.axis axis="x" field="created_at" tick-count="10">
                <flux:chart.axis.line />
                <flux:chart.axis.tick />
            </flux:chart.axis>

            <flux:chart.axis axis="y" tick-start="min" position="right" tick-prefix="$" :format="['notation' => 'compact', 'compactDisplay' => 'short', 'maximumFractionDigits' => 1]">
                <flux:chart.axis.grid />
                <flux:chart.axis.tick />
            </flux:chart.axis>

            <flux:chart.cursor />
        </flux:chart.svg>

        <flux:chart.tooltip>
            <flux:chart.tooltip.heading field="created_at" :format="['hour' => '2-digit', 'minute' => '2-digit', 'hour12' => false]" />
            <flux:chart.tooltip.value field="price" label="{{ __('Price') }}" />
        </flux:chart.tooltip>
    </flux:chart>
</div>
