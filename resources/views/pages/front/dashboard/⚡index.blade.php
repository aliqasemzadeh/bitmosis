<?php

use App\Models\Position;
use App\Models\Record;
use App\Models\Symbol;
use Carbon\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

new #[Layout('components.layouts.app')] class extends Component
{
    public string $symbol = 'BTC';

    public array $data = [];

    #[Computed]
    public function stats()
    {
        return [
            'total' => Position::count(),
            'success' => Position::where('status', 'close')->count(),
            'failed' => Position::where('status', 'liquidated')->count(),
            'open' => Position::where('status', 'open')->count(),
        ];
    }

    #[Computed]
    public function activeSymbols()
    {
        return Symbol::where('status', 'active')->orderBy('row_number')->get();
    }

    public function mount()
    {
        $this->loadData();
    }

    public function loadData()
    {
        $records = Record::where('symbol', $this->symbol)
            ->where('created_at', '>=', Carbon::now()->subHours(24))
            ->latest()
            ->get();

        $this->data = [];
        foreach ($records as $record) {
            $this->data[] = [
                'price' => $record->price,
                'created_at' => Carbon::make($record->created_at)->toString(),
            ];
        }

        $this->data = array_reverse($this->data);
    }
};
?>

<div>
    <x-slot name="title">{{ __('bitmosis.dashboard') }} - {{ config('app.name') }}</x-slot>

    <div class="space-y-6">
        <flux:breadcrumbs>
            <flux:breadcrumbs.item href="{{ route('home') }}" icon="home" />
            <flux:breadcrumbs.item>{{ __('bitmosis.dashboard') }}</flux:breadcrumbs.item>
        </flux:breadcrumbs>

        <div class="relative w-full">
            <flux:heading size="xl" level="1">{{ __('bitmosis.dashboard') }}</flux:heading>
            <flux:subheading size="lg" class="mb-6">{{ __('Overview of your trading activity and market data.') }}</flux:subheading>
            <flux:separator variant="subtle" />
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <flux:card class="flex flex-col items-center justify-center p-4">
            <div class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Total Positions') }}</div>
            <div class="text-2xl font-bold">{{ $this->stats['total'] }}</div>
        </flux:card>
        <flux:card class="flex flex-col items-center justify-center p-4 border-s-4 border-green-500">
            <div class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Successful') }}</div>
            <div class="text-2xl font-bold text-green-600">{{ $this->stats['success'] }}</div>
        </flux:card>
        <flux:card class="flex flex-col items-center justify-center p-4 border-s-4 border-red-500">
            <div class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Failed') }}</div>
            <div class="text-2xl font-bold text-red-600">{{ $this->stats['failed'] }}</div>
        </flux:card>
        <flux:card class="flex flex-col items-center justify-center p-4 border-s-4 border-blue-500">
            <div class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('Open') }}</div>
            <div class="text-2xl font-bold text-blue-600">{{ $this->stats['open'] }}</div>
        </flux:card>
    </div>

    <div class="grid grid-cols-1 gap-6 mb-6">
        <div class="lg:col-span-2">
            <flux:card>
                <div class="flex justify-between items-center mb-4">
                    <flux:heading size="lg">{{ __('Market Chart') }} ({{ $this->symbol }})</flux:heading>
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
            </flux:card>
        </div>

        <div>
            <flux:card>
                <flux:heading size="lg" class="mb-4">{{ __('Active Symbols') }}</flux:heading>
                <div class="space-y-4">
                    @foreach($this->activeSymbols as $symbol)
                        <div class="flex items-center justify-between p-2 hover:bg-zinc-50 dark:hover:bg-zinc-800/50 rounded-lg transition-colors">
                            <div class="flex items-center gap-3">
                                <flux:avatar circle size="xs" src="{{ $symbol->icon_url }}" />
                                <div>
                                    <div class="font-medium">{{ $symbol->title }}</div>
                                    <div class="text-xs text-zinc-500">{{ $symbol->symbol }}</div>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="font-bold">{{ is_array($symbol->getLatestRecordWithCache()) ? 'N/A' : '$'.number_format((float)$symbol->getLatestRecordWithCache(), 2) }}</div>
                                <flux:button variant="ghost" size="xs" href="{{ route('symbol.chart', [$symbol->symbol]) }}" icon="chart-bar"></flux:button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </flux:card>
        </div>
    </div>
</div>
