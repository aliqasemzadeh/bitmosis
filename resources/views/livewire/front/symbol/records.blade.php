<div class="p-6">
    <div class="relative mb-6 w-full">
        <div class="flex justify-between items-center">
            <div>
                <flux:heading size="xl" level="1">{{ __('Symbol Records') }}: {{ $symbol->title }} ({{ $symbol->symbol }})</flux:heading>
                <flux:subheading size="lg" class="mb-6">{{ __('View historical price records for this symbol.') }}</flux:subheading>
            </div>
            <flux:button variant="ghost" icon="chevron-left" href="{{ route('symbol.index') }}">{{ __('Back to Symbols') }}</flux:button>
        </div>
        <flux:separator variant="subtle" />
    </div>

    <flux:card class="mb-6">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <flux:field>
                <flux:label>{{ __('From Date') }}</flux:label>
                <flux:date-picker wire:model.live="fromDate" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('From Time') }}</flux:label>
                <flux:time-picker wire:model.live="fromTime" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('To Date') }}</flux:label>
                <flux:date-picker wire:model.live="toDate" />
            </flux:field>

            <flux:field>
                <flux:label>{{ __('To Time') }}</flux:label>
                <flux:time-picker wire:model.live="toTime" />
            </flux:field>
        </div>
    </flux:card>

    <flux:table :paginate="$records">
        <flux:table.columns>
            <flux:table.column>{{ __('Price') }}</flux:table.column>
            <flux:table.column>{{ __('Date') }}</flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @foreach ($records as $record)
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
