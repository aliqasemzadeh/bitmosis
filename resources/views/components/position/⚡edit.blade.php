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
    public $openRecordSearch = '';
    public $closeRecordSearch = '';
    public $liquidatedRecordSearch = '';
    public $selectedOpenRecordLabel = '';
    public $selectedCloseRecordLabel = '';
    public $selectedLiquidatedRecordLabel = '';

    public function updatedFormOpenRecordId($value)
    {
        if ($value) {
            $record = Record::find($value);
            $this->selectedOpenRecordLabel = $record ? $record->price . ' (' . $record->created_at->format('Y-m-d H:i') . ')' : '';
        } else {
            $this->selectedOpenRecordLabel = '';
        }
    }

    public function updatedFormCloseRecordId($value)
    {
        if ($value) {
            $record = Record::find($value);
            $this->selectedCloseRecordLabel = $record ? $record->price . ' (' . $record->created_at->format('Y-m-d H:i') . ')' : '';
        } else {
            $this->selectedCloseRecordLabel = '';
        }
    }

    public function updatedFormLiquidatedRecordId($value)
    {
        if ($value) {
            $record = Record::find($value);
            $this->selectedLiquidatedRecordLabel = $record ? $record->price . ' (' . $record->created_at->format('Y-m-d H:i') . ')' : '';
        } else {
            $this->selectedLiquidatedRecordLabel = '';
        }
    }

    #[On('panels.administrator.position.edit.assign-data')]
    public function assignData(Position $position)
    {
        $this->form->setPosition($position);

        if ($this->form->open_record_id) {
            $record = Record::find($this->form->open_record_id);
            $this->selectedOpenRecordLabel = $record ? $record->price . ' (' . $record->created_at->format('Y-m-d H:i') . ')' : '';
        }

        if ($this->form->close_record_id) {
            $record = Record::find($this->form->close_record_id);
            $this->selectedCloseRecordLabel = $record ? $record->price . ' (' . $record->created_at->format('Y-m-d H:i') . ')' : '';
        }

        if ($this->form->liquidated_record_id) {
            $record = Record::find($this->form->liquidated_record_id);
            $this->selectedLiquidatedRecordLabel = $record ? $record->price . ' (' . $record->created_at->format('Y-m-d H:i') . ')' : '';
        }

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
    public function openRecords()
    {
        if (! $this->form->symbol) {
            return [];
        }

        return Record::query()
            ->where('symbol', $this->form->symbol)
            ->when($this->openRecordSearch, function ($query) {
                $query->where(function ($q) {
                    $q->where('price', 'like', '%' . $this->openRecordSearch . '%')
                      ->orWhere('created_at', 'like', '%' . $this->openRecordSearch . '%');
                });
            })
            ->latest()
            ->limit(100)
            ->get()
            ->map(fn ($record) => ['value' => $record->id, 'label' => $record->price . ' (' . $record->created_at->format('Y-m-d H:i') . ')'])
            ->toArray();
    }

    #[Computed]
    public function closeRecords()
    {
        if (! $this->form->symbol) {
            return [];
        }

        return Record::query()
            ->where('symbol', $this->form->symbol)
            ->when($this->closeRecordSearch, function ($query) {
                $query->where(function ($q) {
                    $q->where('price', 'like', '%' . $this->closeRecordSearch . '%')
                      ->orWhere('created_at', 'like', '%' . $this->closeRecordSearch . '%');
                });
            })
            ->latest()
            ->limit(100)
            ->get()
            ->map(fn ($record) => ['value' => $record->id, 'label' => $record->price . ' (' . $record->created_at->format('Y-m-d H:i') . ')'])
            ->toArray();
    }

    #[Computed]
    public function liquidatedRecords()
    {
        if (! $this->form->symbol) {
            return [];
        }

        return Record::query()
            ->where('symbol', $this->form->symbol)
            ->when($this->liquidatedRecordSearch, function ($query) {
                $query->where(function ($q) {
                    $q->where('price', 'like', '%' . $this->liquidatedRecordSearch . '%')
                      ->orWhere('created_at', 'like', '%' . $this->liquidatedRecordSearch . '%');
                });
            })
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
            <flux:select wire:model.live="form.open_record_id" label="{{ __('bitmosis.open_record') }}" variant="combobox" :filter="false" :selected-label="$selectedOpenRecordLabel">
                <x-slot name="input">
                    <flux:select.input wire:model.live.debounce.300ms="openRecordSearch" placeholder="{{ __('bitmosis.search_record') }}..." />
                </x-slot>

                @foreach ($this->openRecords as $record)
                    <flux:select.option :value="$record['value']" wire:key="open-{{ $record['value'] }}">{{ $record['label'] }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:error name="form.open_record_id" />
        </flux:field>

        <flux:field>
            <flux:select wire:model.live="form.close_record_id" label="{{ __('bitmosis.close_record') }}" variant="combobox" :filter="false" :selected-label="$selectedCloseRecordLabel">
                <x-slot name="input">
                    <flux:select.input wire:model.live.debounce.300ms="closeRecordSearch" placeholder="{{ __('bitmosis.search_record') }}..." />
                </x-slot>

                <flux:select.option value="">{{ __('bitmosis.none') }}</flux:select.option>
                @foreach ($this->closeRecords as $record)
                    <flux:select.option :value="$record['value']" wire:key="close-{{ $record['value'] }}">{{ $record['label'] }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:error name="form.close_record_id" />
        </flux:field>

        <flux:field>
            <flux:select wire:model.live="form.liquidated_record_id" label="{{ __('bitmosis.liquidated_record') }}" variant="combobox" :filter="false" :selected-label="$selectedLiquidatedRecordLabel">
                <x-slot name="input">
                    <flux:select.input wire:model.live.debounce.300ms="liquidatedRecordSearch" placeholder="{{ __('bitmosis.search_record') }}..." />
                </x-slot>

                <flux:select.option value="">{{ __('bitmosis.none') }}</flux:select.option>
                @foreach ($this->liquidatedRecords as $record)
                    <flux:select.option :value="$record['value']" wire:key="liq-{{ $record['value'] }}">{{ $record['label'] }}</flux:select.option>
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
