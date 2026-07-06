<?php

use App\Models\Record;
use App\Models\Symbol;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('components.layouts.app')] class extends Component
{
    public string $symbol;

    public Symbol $symbolModel;

    public array $data = [];

    public function mount($symbol)
    {
        $this->symbol = $symbol;
        $this->loadData();
    }

    public function loadData()
    {
        $records = Record::where('symbol', $this->symbol)
            ->where('created_at', '>=', Carbon::today())
            ->latest()
            ->take(config('bitmosis.range_checker') * 72)
            ->get();

        $this->data = [];
        foreach ($records as $record) {
            $this->data[] = [
                'price' => $record->price,
                'created_at' => Carbon::make($record->created_at)->toString(),
            ];
        }

        $this->data = array_reverse($this->data);
        $this->symbolModel = Symbol::where('symbol', $this->symbol)->first();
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

    <flux:chart wire:model="data" class="aspect-3/1" wire:poll.60s="loadData">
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
