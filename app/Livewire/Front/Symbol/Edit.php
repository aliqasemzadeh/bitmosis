<?php

namespace App\Livewire\Front\Symbol;

use App\Models\Symbol;
use Flux\Flux;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

class Edit extends Component
{
    use WithFileUploads;

    public $symbolId;
    public $title = '';
    public $description = '';
    public $symbol = '';
    public $status = '';
    public $icon;
    public $row_number = 1;

    protected function rules()
    {
        return [
            'title' => 'required|string|max:255',
            'symbol' => 'required|string|max:255|unique:symbols,symbol,' . $this->symbolId,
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

    public function render()
    {
        return view('livewire.front.symbol.edit');
    }
}
