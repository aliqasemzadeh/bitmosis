<flux:modal name="front.symbol.create.modal" :show="false" variant="flyout" position="right">
    <div class="space-y-6">
        <div class="flex justify-between items-center">
            <div>
                <flux:heading size="lg">{{ __('Create Symbol') }}</flux:heading>
                <flux:text class="mt-2">{{ __('Create a new symbol with icon (PNG only)') }}</flux:text>
            </div>
            <flux:modal.close>
                <flux:button variant="ghost" icon="x-mark" size="sm"></flux:button>
            </flux:modal.close>
        </div>

        <!-- Modal body -->
        <form wire:submit="create" method="post">
            <div class="pb-2">
                <flux:field>
                    <flux:label>{{ __('jetadmin.title') }}</flux:label>

                    <flux:input wire:model="title" type="text" />

                    <flux:error name="title" />
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('jetadmin.symbol') }}</flux:label>

                    <flux:input wire:model="symbol" type="text" />

                    <flux:error name="symbol" />
                </flux:field>

                <flux:textarea wire:model="description" :label="__('jetadmin.description')" rows="auto" />

                <flux:field>
                    <flux:label>{{ __('jetadmin.icon') }}</flux:label>

                    <flux:input wire:model="icon" type="file" accept=".png" />
                    <div class="text-xs text-gray-500 mt-1">{{ __('Only PNG files are accepted') }}</div>

                    <flux:error name="icon" />
                </flux:field>

            </div>
            <button type="submit" class="btn-default btn-indigo w-full">
                {{ __('jetadmin.create') }}
            </button>
        </form>
    </div>
</flux:modal>
