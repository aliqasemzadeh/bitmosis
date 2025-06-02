<div>
    <div class="relative mb-6 w-full">
        <flux:heading size="xl" level="1">{{ __('jetadmin.contacts') }}</flux:heading>
        <flux:subheading size="lg" class="mb-6">{{ __('jetadmin.contacts_description') }}</flux:subheading>
        <flux:separator variant="subtle" />
    </div>


    <livewire:front.symbol.create />

    <flux:table>
        <flux:table.columns>
            <flux:table.column>Symbol</flux:table.column>
            <flux:table.column>Actions</flux:table.column>
        </flux:table.columns>

        <flux:table.rows>
            @foreach($symbols as $symbol)
                <flux:table.row :key="$symbol->id">
                    <flux:table.cell class="flex items-center gap-3">
                        {{ $symbol->title }}
                    </flux:table.cell>

                    <flux:table.cell>
                        <flux:badge size="sm" inset="top bottom">{{ $order->status }}</flux:badge>
                    </flux:table.cell>
                    <flux:table.cell variant="strong">{{ $order->symbol }}</flux:table.cell>
                    <flux:table.cell>
                        <flux:button variant="ghost" size="sm" icon="ellipsis-horizontal" inset="top bottom"></flux:button>
                    </flux:table.cell>
                </flux:table.row>
            @endforeach
        </flux:table.rows>
    </flux:table>
</div>
