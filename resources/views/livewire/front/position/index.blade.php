<div class="p-6" wire:poll.10s>
    <div class="relative mb-6 w-full">
        <flux:heading size="xl" level="1">{{ __('bitmosis.positions') }}</flux:heading>
        <flux:subheading size="lg" class="mb-6">{{ __('bitmosis.view_manage_positions') }}</flux:subheading>
        <flux:separator variant="subtle" />
    </div>

    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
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
    </div>

    <flux:table :paginate="$this->positions">
        <flux:table.columns>
            <flux:table.column sortable :sorted="$sortBy === 'symbol'" :direction="$sortDirection" wire:click="sort('symbol')">{{ __('bitmosis.symbol') }}</flux:table.column>
            <flux:table.column sortable :sorted="$sortBy === 'status'" :direction="$sortDirection" wire:click="sort('status')">{{ __('bitmosis.status') }}</flux:table.column>
            <flux:table.column sortable :sorted="$sortBy === 'created_at'" :direction="$sortDirection" wire:click="sort('created_at')">{{ __('bitmosis.date') }}</flux:table.column>
            <flux:table.column>{{ __('bitmosis.open_price') }}</flux:table.column>
            <flux:table.column>{{ __('bitmosis.current_price') }}</flux:table.column>
            <flux:table.column>{{ __('bitmosis.close_liq_price') }}</flux:table.column>
            <flux:table.column sortable :sorted="$sortBy === 'profit'" :direction="$sortDirection" wire:click="sort('profit')">{{ __('bitmosis.profit') }}</flux:table.column>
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

                    <flux:table.cell>
                        @php
                            $profit = $position->current_profit;
                        @endphp
                        <span class="{{ $profit >= 0 ? 'text-green-600' : 'text-red-600' }} font-medium">
                            {{ number_format($profit, 2) }}%
                        </span>
                    </flux:table.cell>

                    <flux:table.cell align="end">
                        <div class="flex justify-end gap-2">
                            <flux:tooltip content="{{ __('bitmosis.edit') }}">
                                <flux:button size="xs" variant="primary" color="blue" icon="pencil" icon:variant="outline" wire:click="$dispatch('panels.front.position.edit.assign-data', { position: {{ $position->id }} })" />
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
</div>
