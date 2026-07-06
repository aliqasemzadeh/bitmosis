<?php

use App\Livewire\Forms\PositionForm;
use App\Models\Position;
use App\Models\Record;
use App\Models\Symbol;
use Flux\Flux;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public PositionForm $form;

    #[On('panels.administrator.position.edit.assign-data')]
    public function assignData(Position $position)
    {
        $this->form->setPosition($position);

        Flux::modal('position-edit-modal')->show();
    }

    public function save()
    {
        $this->form->update();

        $this->dispatch('refresh-data');

        Flux::modal('position-edit-modal')->close();

        Flux::toast(__('bitmosis.position_updated_success'));
    }

    #[Computed]
    public function symbols()
    {
        return Symbol::query()
            ->select('symbol', 'title')
            ->get()
            ->map(fn ($symbol) => ['value' => $symbol->symbol, 'label' => $symbol->symbol . ' - ' . $symbol->title])
            ->toArray();
    }

    #[Computed]
    public function records()
    {
        if (! $this->form->symbol) {
            return [];
        }

        return Record::query()
            ->where('symbol', $this->form->symbol)
            ->latest()
            ->limit(100)
            ->get()
            ->map(fn ($record) => ['value' => $record->id, 'label' => $record->price . ' (' . $record->created_at->format('Y-m-d H:i') . ')'])
            ->toArray();
    }
};
?>

<flux:modal name="position-edit-modal" flyout position="right" class="md:w-96">
    <form wire:submit="save" class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('bitmosis.edit_position') }}</flux:heading>
            <flux:subheading>{{ __('bitmosis.edit_position_details') }}</flux:subheading>
        </div>

        <flux:field>
            <flux:select wire:model.live="form.symbol" label="{{ __('bitmosis.symbol') }}" placeholder="{{ __('bitmosis.select_symbol') }}" searchable>
                @foreach ($this->symbols as $symbol)
                    <flux:select.option :value="$symbol['value']">{{ $symbol['label'] }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:error name="form.symbol" />
        </flux:field>

        <flux:field>
            <flux:select wire:model="form.status" label="{{ __('bitmosis.status') }}">
                <flux:select.option value="open">{{ __('bitmosis.open') }}</flux:select.option>
                <flux:select.option value="close">{{ __('bitmosis.close') }}</flux:select.option>
                <flux:select.option value="liquidated">{{ __('bitmosis.liquidated') }}</flux:select.option>
            </flux:select>
            <flux:error name="form.status" />
        </flux:field>

        <flux:field>
            <flux:select wire:model="form.open_record_id" label="{{ __('bitmosis.open_record') }}" placeholder="{{ __('bitmosis.select_record') }}" searchable>
                @foreach ($this->records as $record)
                    <flux:select.option :value="$record['value']">{{ $record['label'] }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:error name="form.open_record_id" />
        </flux:field>

        <flux:field>
            <flux:select wire:model="form.close_record_id" label="{{ __('bitmosis.close_record') }}" placeholder="{{ __('bitmosis.select_record') }}" searchable>
                <flux:select.option value="">{{ __('bitmosis.none') }}</flux:select.option>
                @foreach ($this->records as $record)
                    <flux:select.option :value="$record['value']">{{ $record['label'] }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:error name="form.close_record_id" />
        </flux:field>

        <flux:field>
            <flux:select wire:model="form.liquidated_record_id" label="{{ __('bitmosis.liquidated_record') }}" placeholder="{{ __('bitmosis.select_record') }}" searchable>
                <flux:select.option value="">{{ __('bitmosis.none') }}</flux:select.option>
                @foreach ($this->records as $record)
                    <flux:select.option :value="$record['value']">{{ $record['label'] }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:error name="form.liquidated_record_id" />
        </flux:field>

        <flux:field>
            <flux:input type="number" step="0.01" wire:model="form.profit" label="{{ __('bitmosis.profit') }}" />
            <flux:error name="form.profit" />
        </flux:field>

        <div class="flex">
            <flux:spacer />
            <flux:button type="submit" variant="primary" color="teal" class="w-full">{{ __('bitmosis.save') }}</flux:button>
        </div>
    </form>
</flux:modal>
