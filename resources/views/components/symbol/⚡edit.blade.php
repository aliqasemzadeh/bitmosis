<?php

use App\Livewire\Forms\SymbolForm;
use App\Models\Symbol;
use Flux\Flux;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public SymbolForm $form;

    #[On('front.symbol.edit.assign-data')]
    public function assignData($id)
    {
        $symbol = Symbol::find($id);
        $this->form->setSymbol($symbol);
    }

    public function edit()
    {
        $this->form->update();

        $this->dispatch('front.symbol.index.render');
        Flux::modal('front.symbol.edit.modal')->close();
        Flux::toast('Your changes have been saved.');
    }
};
?>

<flux:modal name="front.symbol.edit.modal" variant="flyout" position="right">
    <div class="space-y-6">
        <div class="flex justify-between items-center">
            <div>
                <flux:heading size="lg">{{ __('Edit Symbol') }}</flux:heading>
                <flux:text class="mt-2">{{ __('Edit existing symbol with icon (PNG only)') }}</flux:text>
            </div>
        </div>

        <!-- Modal body -->
        <form wire:submit="edit" method="post">
            <div class="pb-2">
                <flux:field>
                    <flux:label>{{ __('Title') }}</flux:label>

                    <flux:input wire:model="form.title" type="text" />

                    <flux:error name="form.title" />
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('Symbol') }}</flux:label>

                    <flux:input wire:model="form.symbol" type="text" />

                    <flux:error name="form.symbol" />
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('Row Number') }}</flux:label>

                    <flux:input wire:model="form.row_number" type="number" min="0" />

                    <flux:error name="form.row_number" />
                </flux:field>

                <flux:textarea wire:model="form.description" :label="__('Description')" rows="auto" />

                <flux:field>
                    <flux:label>{{ __('Icon') }}</flux:label>

                    <flux:input wire:model="form.icon" type="file" accept=".png" />
                    <div class="text-xs text-gray-500 mt-1">{{ __('Only PNG files are accepted') }}</div>

                    <flux:error name="form.icon" />
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('Status') }}</flux:label>

                    <flux:select wire:model="form.status">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </flux:select>

                    <flux:error name="form.status" />
                </flux:field>

            </div>
            <flux:button type="submit" class="w-full" variant="primary" color="teal">
                {{ __('Update') }}
            </flux:button>
        </form>
    </div>
</flux:modal>
