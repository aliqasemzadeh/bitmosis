<flux:modal name="front.symbol.create.modal" variant="flyout" position="right">
    <div class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('Create Symbol') }}</flux:heading>
            <flux:text class="mt-2">{{ __('You can ') }}</flux:text>
        </div>

        <!-- Modal body -->
        <form wire:submit="create" method="post">
            <div class="pb-2">
                <flux:field>
                    <flux:field>
                        <flux:label>{{ __('jetadmin.name') }}</flux:label>

                        <flux:input wire:model="name" type="text" />

                        <flux:error name="name" />
                    </flux:field>
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('jetadmin.address') }}</flux:label>

                    <flux:input wire:model="address" type="address" />

                    <flux:error name="address" />
                </flux:field>

                <flux:textarea wire:model="description" :label="__('jetadmin.description')" rows="auto" />

                <flux:field>
                    <flux:label>{{ __('jetadmin.image') }}</flux:label>

                    <flux:input wire:model="image" type="file" />

                    <flux:error name="image" />
                </flux:field>

            </div>
            <button type="submit" class="btn-default btn-indigo w-full">
                {{ __('jetadmin.create') }}
            </button>
        </form>
    </div>
</flux:modal>
