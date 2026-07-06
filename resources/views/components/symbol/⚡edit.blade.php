<?php

use App\Models\Symbol;
use Flux\Flux;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public $symbolId;

    public $title = '';

    public $description = '';

    public $symbol = '';

    public $status = 'active';

    public $icon;

    public $row_number = 1;

    protected function rules()
    {
        return [
            'title' => 'required|string|max:255',
            'symbol' => 'required|string|max:255|unique:symbols,symbol,'.$this->symbolId,
            'description' => 'nullable|string',
            'icon' => 'nullable|image|mimes:png|max:1024',
            'status' => 'required|string|in:active,inactive',
            'row_number' => 'required|integer|min:0',
        ];
    }

    #[On('front.symbol.edit.assign-data')]
    public function assignData($id)
    {
        $this->symbolId = $id;
        $symbol = Symbol::find($id);
        $this->title = $symbol->title;
        $this->description = $symbol->description;
        $this->symbol = $symbol->symbol;
        $this->row_number = $symbol->row_number;
        $this->status = $symbol->status;
    }

    public function edit()
    {
        $this->validate();

        $symbol = Symbol::find($this->symbolId);

        $data = [
            'title' => $this->title,
            'symbol' => $this->symbol,
            'row_number' => $this->row_number,
            'description' => $this->description,
            'status' => $this->status,
        ];

        if ($this->icon) {
            $iconPath = $this->icon->storePublicly('icons', 'public');
            $data['icon'] = $iconPath;
        }

        $symbol->update($data);

        $this->reset('icon');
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

                    <flux:input wire:model="title" type="text" />

                    <flux:error name="title" />
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('Symbol') }}</flux:label>

                    <flux:input wire:model="symbol" type="text" />

                    <flux:error name="symbol" />
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('Row Number') }}</flux:label>

                    <flux:input wire:model="row_number" type="number" min="0" />

                    <flux:error name="row_number" />
                </flux:field>

                <flux:textarea wire:model="description" :label="__('Description')" rows="auto" />

                <flux:field>
                    <flux:label>{{ __('Icon') }}</flux:label>

                    <flux:input wire:model="icon" type="file" accept=".png" />
                    <div class="text-xs text-gray-500 mt-1">{{ __('Only PNG files are accepted') }}</div>

                    <flux:error name="icon" />
                </flux:field>

                <flux:field>
                    <flux:label>{{ __('Status') }}</flux:label>

                    <flux:select wire:model="status">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </flux:select>

                    <flux:error name="status" />
                </flux:field>

            </div>
            <flux:button type="submit" class="w-full" variant="primary" color="teal">
                {{ __('Update') }}
            </flux:button>
        </form>
    </div>
</flux:modal>
