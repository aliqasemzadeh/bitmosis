<div class="p-6">
    <div class="relative mb-6 w-full">
        <flux:heading size="xl" level="1">{{ __('Positions') }}</flux:heading>
        <flux:subheading size="lg" class="mb-6">{{ __('View and manage your trading positions.') }}</flux:subheading>
        <flux:separator variant="subtle" />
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

    <flux:table :paginate="$this->positions">
        <flux:table.columns>
            <flux:table.column sortable :sorted="$sortBy === 'symbol'" :direction="$sortDirection" wire:click="sort('symbol')">{{ __('Symbol') }}</flux:table.column>
            <flux:table.column sortable :sorted="$sortBy === 'status'" :direction="$sortDirection" wire:click="sort('status')">{{ __('Status') }}</flux:table.column>
            <flux:table.column sortable :sorted="$sortBy === 'profit'" :direction="$sortDirection" wire:click="sort('profit')">{{ __('Profit') }}</flux:table.column>
            <flux:table.column>{{ __('Open Price') }}</flux:table.column>
            <flux:table.column>{{ __('Close/Liq Price') }}</flux:table.column>
            <flux:table.column sortable :sorted="$sortBy === 'created_at'" :direction="$sortDirection" wire:click="sort('created_at')">{{ __('Date') }}</flux:table.column>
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

                    <flux:table.cell>
                        <span class="{{ $position->profit >= 0 ? 'text-green-600' : 'text-red-600' }}">
                            {{ number_format($position->profit, 2) }}%
                        </span>
                    </flux:table.cell>

                    <flux:table.cell>
                        {{ $position->openRecord?->price ?? '-' }}
                    </flux:table.cell>

                    <flux:table.cell>
                        @if($position->status === 'close')
                            {{ $position->closeRecord?->price ?? '-' }}
                        @elseif($position->status === 'liquidated')
                            {{ $position->liquidatedRecord?->price ?? '-' }}
                        @else
                            -
                        @endif
                    </flux:table.cell>

                    <flux:table.cell class="whitespace-nowrap">
                        {{ $position->created_at->format('Y-m-d H:i') }}
                    </flux:table.cell>

                    <flux:table.cell>
                        <flux:button variant="ghost" size="sm" icon="ellipsis-horizontal"></flux:button>
                    </flux:table.cell>
                </flux:table.row>
            @endforeach
        </flux:table.rows>
    </flux:table>
</div>
