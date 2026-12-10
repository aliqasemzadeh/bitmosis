<?php

use App\Models\Position;
use Flux\Flux;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

new #[Layout('components.layouts.app')] class extends Component
{
    use WithPagination;

    public $fromDate;

    public $fromTime = '00:00';

    public $toDate;

    public $toTime = '23:59';

    public $sortBy = 'created_at';

    public $sortDirection = 'desc';

    public function mount()
    {
        $this->fromDate = now()->subDays(30)->format('Y-m-d');
        $this->toDate = now()->format('Y-m-d');
    }

    #[On('refresh-data')]
    public function refreshData()
    {
        $this->resetPage();
    }

    public function filter()
    {
        $this->resetPage();
    }

    public function delete(Position $position)
    {
        $position->delete();

        Flux::toast(__('bitmosis.delete_success'));
    }

    public function deleteAll()
    {
        Position::query()->delete();

        unset($this->positions, $this->stats);
        $this->resetPage();

        Flux::toast(__('bitmosis.delete_all_success'));
    }

    public function sort($column)
    {
        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = 'asc';
        }
    }

    #[Computed]
    public function positions()
    {
        $query = Position::query()
            ->with(['symbolRelation', 'openRecord', 'closeRecord', 'liquidatedRecord']);

        if ($this->fromDate) {
            $from = Carbon::parse($this->fromDate.' '.$this->fromTime);
            $query->where('created_at', '>=', $from);
        }

        if ($this->toDate) {
            $to = Carbon::parse($this->toDate.' '.$this->toTime);
            $query->where('created_at', '<=', $to);
        }

        return $query->tap(fn ($query) => $this->sortBy ? $query->orderBy($this->sortBy, $this->sortDirection) : $query)
            ->paginate(config('bitmosis.per_page'));
    }

    #[Computed]
    public function stats()
    {
        $total = Position::count();
        $success = Position::where('status', 'close')->count();
        $failed = Position::where('status', 'liquidated')->count();
        $open = Position::where('status', 'open')->count();

        $closedAndLiquidated = $success + $failed;
        $winRate = $closedAndLiquidated > 0 ? ($success / $closedAndLiquidated) * 100 : 0;
        $totalProfit = Position::whereIn('status', ['close', 'liquidated'])->sum('net_profit');

        return [
            'total' => $total,
            'success' => $success,
            'failed' => $failed,
            'open' => $open,
            'win_rate' => number_format($winRate, 2),
            'total_profit' => number_format($totalProfit, 3),
        ];
    }
};
?>

<div class="p-6" wire:poll.10s>
    <x-slot name="title">{{ __('bitmosis.positions') }} - {{ config('app.name') }}</x-slot>

    <div class="space-y-6">
        <flux:breadcrumbs>
            <flux:breadcrumbs.item href="{{ route('home') }}" icon="home" />
            <flux:breadcrumbs.item>{{ __('bitmosis.positions') }}</flux:breadcrumbs.item>
        </flux:breadcrumbs>

        <div class="relative w-full">
            <div class="flex items-center justify-between">
                <div>
                    <flux:heading size="xl" level="1">{{ __('bitmosis.positions') }}</flux:heading>
                    <flux:subheading size="lg" class="mb-6">{{ __('bitmosis.view_manage_positions') }}</flux:subheading>
                </div>

                <div class="flex gap-2">
                    <flux:button variant="primary" color="red" icon="trash" wire:click="deleteAll" wire:confirm="{{ __('bitmosis.are_you_sure_delete_all_positions') }}">
                        {{ __('bitmosis.delete_all_positions') }}
                    </flux:button>

                    <flux:modal.trigger name="position-create-modal">
                        <flux:button variant="primary" color="teal" icon="plus">
                            {{ __('bitmosis.create_position') }}
                        </flux:button>
                    </flux:modal.trigger>
                </div>
            </div>
            <flux:separator variant="subtle" />
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
        <flux:card class="flex flex-col items-center justify-center p-4">
            <div class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('bitmosis.total_positions') }}</div>
            <div class="text-2xl font-bold">{{ $this->stats['total'] }}</div>
        </flux:card>
        <flux:card class="flex flex-col items-center justify-center p-4 border-s-4 border-green-500">
            <div class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('bitmosis.successful') }}</div>
            <div class="text-2xl font-bold text-green-600">{{ $this->stats['success'] }}</div>
        </flux:card>
        <flux:card class="flex flex-col items-center justify-center p-4 border-s-4 border-red-500">
            <div class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('bitmosis.failed') }}</div>
            <div class="text-2xl font-bold text-red-600">{{ $this->stats['failed'] }}</div>
        </flux:card>
        <flux:card class="flex flex-col items-center justify-center p-4 border-s-4 border-blue-500">
            <div class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('bitmosis.open') }}</div>
            <div class="text-2xl font-bold text-blue-600">{{ $this->stats['open'] }}</div>
        </flux:card>
        <flux:card class="flex flex-col items-center justify-center p-4 border-s-4 border-amber-500">
            <div class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('bitmosis.win_rate') }}</div>
            <div class="text-2xl font-bold text-amber-600">{{ $this->stats['win_rate'] }}%</div>
        </flux:card>
        <flux:card class="flex flex-col items-center justify-center p-4 border-s-4 border-purple-500">
            <div class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('bitmosis.total_profit') }}</div>
            <div class="text-2xl font-bold text-purple-600">{{ $this->stats['total_profit'] }}%</div>
        </flux:card>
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

    <flux:table :paginate="$this->positions">
        <flux:table.columns>
            <flux:table.column sortable :sorted="$sortBy === 'symbol'" :direction="$sortDirection" wire:click="sort('symbol')">{{ __('bitmosis.symbol') }}</flux:table.column>
            <flux:table.column sortable :sorted="$sortBy === 'status'" :direction="$sortDirection" wire:click="sort('status')">{{ __('bitmosis.status') }}</flux:table.column>
            <flux:table.column sortable :sorted="$sortBy === 'created_at'" :direction="$sortDirection" wire:click="sort('created_at')">{{ __('bitmosis.date') }}</flux:table.column>
            <flux:table.column>{{ __('bitmosis.open_price') }}</flux:table.column>
            <flux:table.column>{{ __('bitmosis.current_price') }}</flux:table.column>
            <flux:table.column>{{ __('bitmosis.close_liq_price') }}</flux:table.column>
            <flux:table.column>{{ __('bitmosis.buy_amount') }}</flux:table.column>
            <flux:table.column>{{ __('bitmosis.sell_amount') }}</flux:table.column>
            <flux:table.column sortable :sorted="$sortBy === 'net_profit'" :direction="$sortDirection" wire:click="sort('net_profit')">{{ __('bitmosis.final_profit') }}</flux:table.column>
            <flux:table.column>{{ __('bitmosis.duration') }}</flux:table.column>
            <flux:table.column align="end">{{ __('bitmosis.actions') }}</flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @foreach ($this->positions as $position)
                <flux:table.row :key="$position->id">
                    <flux:table.cell class="font-medium">
                        {{ $position->symbol }}
                    </flux:table.cell>

                    <flux:table.cell>
                        @php
                            $color = match($position->status) {
                                'close' => 'green',
                                'liquidated' => 'red',
                                'open' => 'blue',
                                default => 'zinc',
                            };
                        @endphp
                        <flux:badge size="sm" :color="$color">{{ __(ucfirst($position->status)) }}</flux:badge>
                    </flux:table.cell>

                    <flux:table.cell class="whitespace-nowrap text-xs">
                        {{ $position->created_at->format('Y-m-d H:i') }}
                    </flux:table.cell>

                    <flux:table.cell>
                        {{ number_format($position->openRecord?->price ?? 0, 2) }}
                    </flux:table.cell>

                    <flux:table.cell>
                        @if($position->status === 'open')
                            <span class="font-bold">{{ number_format($position->current_price, 2) }}</span>
                        @else
                            -
                        @endif
                    </flux:table.cell>

                    <flux:table.cell>
                        @if($position->status === 'close')
                            {{ number_format($position->closeRecord?->price ?? 0, 2) }}
                        @elseif($position->status === 'liquidated')
                            {{ number_format($position->liquidatedRecord?->price ?? 0, 2) }}
                        @else
                            -
                        @endif
                    </flux:table.cell>

                    <flux:table.cell class="whitespace-nowrap text-xs">
                        @if($position->buy_amount_in || $position->buy_amount_out)
                            <div>{{ __('bitmosis.buy_usdc') }}: {{ $position->buy_usdc }}</div>
                            <div>{{ __('bitmosis.buy_btc') }}: {{ $position->buy_btc }}</div>
                        @else
                            —
                        @endif
                    </flux:table.cell>

                    <flux:table.cell class="whitespace-nowrap text-xs">
                        @if($position->sell_amount_in || $position->sell_amount_out)
                            <div>{{ __('bitmosis.sell_btc') }}: {{ $position->sell_btc }}</div>
                            <div>{{ __('bitmosis.sell_usdc') }}: {{ $position->sell_usdc }}</div>
                        @else
                            —
                        @endif
                    </flux:table.cell>

                    <flux:table.cell>
                        @php
                            $finalProfit = $position->final_profit;
                        @endphp
                        <span class="{{ $finalProfit >= 0 ? 'text-green-600' : 'text-red-600' }} font-medium">
                            {{ number_format($finalProfit, 3) }}%
                        </span>
                    </flux:table.cell>

                    <flux:table.cell>
                        @php
                            $start = $position->openRecord?->created_at;
                            $end = ($position->status === 'close') ? $position->closeRecord?->created_at : (($position->status === 'liquidated') ? $position->liquidatedRecord?->created_at : null);
                            $duration = ($start && $end) ? $start->diff($end)->format('%h:%I:%S') : '-';
                        @endphp
                        {{ $duration }}
                    </flux:table.cell>

                    <flux:table.cell align="end">
                        <div class="flex justify-end gap-2">
                            <flux:tooltip content="{{ __('bitmosis.edit') }}">
                                <flux:button size="xs" variant="primary" color="blue" icon="pencil" icon:variant="outline" wire:click="$dispatch('panels.administrator.position.edit.assign-data', { position: {{ $position->id }} })" />
                            </flux:tooltip>

                            <flux:tooltip content="{{ __('bitmosis.delete') }}">
                                <flux:button size="xs" variant="primary" color="red" icon="trash" icon:variant="outline" wire:click="delete({{ $position->id }})" wire:confirm="{{ __('bitmosis.are_you_sure') }}" />
                            </flux:tooltip>
                        </div>
                    </flux:table.cell>
                </flux:table.row>
            @endforeach
        </flux:table.rows>
    </flux:table>

    <livewire:position.create />
    <livewire:position.edit />
</div>
