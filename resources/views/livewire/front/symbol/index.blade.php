<div>
    <div class="relative mb-6 w-full">
        <div class="flex justify-between items-center">
            <div>
                <flux:heading size="xl" level="1">{{ __('jetadmin.contacts') }}</flux:heading>
                <flux:subheading size="lg" class="mb-6">{{ __('jetadmin.contacts_description') }}</flux:subheading>
            </div>
            <flux:modal.trigger name="front.symbol.create.modal">
                <flux:button variant="primary">Create Symbol</flux:button>
            </flux:modal.trigger>
        </div>
        <flux:separator variant="subtle" />
    </div>


    <livewire:front.symbol.create />

    <flux:modal.trigger name="edit-profile">
        <flux:button>Edit profile</flux:button>
    </flux:modal.trigger>

    <flux:modal name="edit-profile" :show="false" class="md:w-96">
        <div class="space-y-6">
            <div>
                <flux:heading size="lg">Update profile</flux:heading>
                <flux:text class="mt-2">Make changes to your personal details.</flux:text>
            </div>

            <flux:input label="Name" placeholder="Your name" />

            <flux:input label="Date of birth" type="date" />

            <div class="flex justify-between">
                <flux:modal.close>
                    <flux:button variant="subtle">Cancel</flux:button>
                </flux:modal.close>

                <flux:button type="submit" variant="primary">Save changes</flux:button>
            </div>
        </div>
    </flux:modal>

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
