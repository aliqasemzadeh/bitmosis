<?php

use App\Models\Position;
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

    public $limit = 1440;

    public function mount($symbol)
    {
        $this->symbol = $symbol;
        $this->symbolModel = Symbol::where('symbol', $this->symbol)->first();
    }

    public function filter()
    {
        // Just trigger re-render
    }

    #[Computed]
    public function data()
    {
        $records = Record::where('symbol', $this->symbol)
            ->latest()
            ->take($this->limit)
            ->get();

        $data = [];
        $indexByRecordId = [];

        foreach (array_reverse($records->all()) as $index => $record) {
            $indexByRecordId[$record->id] = $index;
            $data[] = [
                'price' => $record->price,
                'created_at' => Carbon::make($record->created_at)->toString(),
            ];
        }

        $recordIds = array_keys($indexByRecordId);

        if ($recordIds === []) {
            return $data;
        }

        $positions = Position::query()
            ->with(['openRecord', 'closeRecord', 'liquidatedRecord', 'symbolRelation'])
            ->where('symbol', $this->symbol)
            ->where(function ($query) use ($recordIds) {
                $query->whereIn('open_record_id', $recordIds)
                    ->orWhereIn('close_record_id', $recordIds)
                    ->orWhereIn('liquidated_record_id', $recordIds);
            })
            ->get();

        foreach ($positions as $position) {
            if ($position->open_record_id && isset($indexByRecordId[$position->open_record_id])) {
                $index = $indexByRecordId[$position->open_record_id];
                $data[$index]['position_open'] = $position->openRecord?->price;

                $this->appendPositionTooltip($data, $index, $position);

                if ($position->status === 'open') {
                    $data[$index]['position_net_profit'] = round($position->current_net_profit, 2);
                }
            }

            $closeRecordId = match ($position->status) {
                'close' => $position->close_record_id,
                'liquidated' => $position->liquidated_record_id,
                default => null,
            };

            if (! $closeRecordId || ! isset($indexByRecordId[$closeRecordId])) {
                continue;
            }

            $index = $indexByRecordId[$closeRecordId];
            $closePrice = match ($position->status) {
                'close' => $position->closeRecord?->price,
                'liquidated' => $position->liquidatedRecord?->price,
                default => null,
            };

            if ($closePrice === null) {
                continue;
            }

            if (($position->net_profit ?? $position->current_net_profit) >= 0) {
                $data[$index]['position_close_profit'] = $closePrice;
            } else {
                $data[$index]['position_close_loss'] = $closePrice;
            }

            $this->appendPositionTooltip($data, $index, $position);
            $data[$index]['position_net_profit'] = round($position->net_profit ?? $position->current_net_profit, 2);
        }

        return $data;
    }

    private function appendPositionTooltip(array &$data, int $index, Position $position): void
    {
        $label = '#'.$position->id;

        if (isset($data[$index]['position_number'])) {
            $data[$index]['position_number'] .= ', '.$label;
        } else {
            $data[$index]['position_number'] = $label;
        }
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
                <flux:label>{{ __('bitmosis.limit') }}</flux:label>
                <flux:input wire:model="limit" type="number" />
            </flux:field>

            <flux:button variant="primary" color="teal" icon="funnel" wire:click="filter" class="w-full">
                {{ __('bitmosis.filter') }}
            </flux:button>
        </div>
    </flux:card>

    <flux:chart :value="$this->data" class="aspect-3/1">
        <flux:chart.svg>
            <flux:chart.line field="price" class="text-pink-500 dark:text-pink-400" curve="none" />

            <flux:chart.point field="position_open" class="text-purple-500 dark:text-purple-400" r="5" stroke-width="2" />
            <flux:chart.point field="position_close_profit" class="text-green-500 dark:text-green-400" r="5" stroke-width="2" />
            <flux:chart.point field="position_close_loss" class="text-red-500 dark:text-red-400" r="5" stroke-width="2" />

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
            <flux:chart.tooltip.value field="price" label="{{ __('bitmosis.price') }}" />
            <flux:chart.tooltip.value field="position_number" label="{{ __('bitmosis.position_number') }}" />
            <flux:chart.tooltip.value field="position_net_profit" label="{{ __('bitmosis.net_profit') }}" suffix="%" :format="['minimumFractionDigits' => 2, 'maximumFractionDigits' => 2]" />
        </flux:chart.tooltip>

        <div class="flex justify-center gap-6 pt-4">
            <flux:chart.legend label="{{ __('bitmosis.position_opened') }}">
                <flux:chart.legend.indicator class="bg-purple-500" />
            </flux:chart.legend>
            <flux:chart.legend label="{{ __('bitmosis.position_closed_profit') }}">
                <flux:chart.legend.indicator class="bg-green-500" />
            </flux:chart.legend>
            <flux:chart.legend label="{{ __('bitmosis.position_closed_loss') }}">
                <flux:chart.legend.indicator class="bg-red-500" />
            </flux:chart.legend>
        </div>
    </flux:chart>
</div>
