<?php

namespace App\Livewire\Forms;

use App\Models\Symbol;
use Livewire\Attributes\Validate;
use Livewire\Form;

class SymbolForm extends Form
{
    public ?Symbol $symbolModel = null;

    public $title = '';

    public $symbol = '';

    public $description = '';

    public $row_number = 1;

    public $status = 'active';

    public $icon;

    public function rules()
    {
        return [
            'title' => 'required|string|max:255',
            'symbol' => 'required|string|max:255|unique:symbols,symbol,' . ($this->symbolModel?->id ?? 'NULL'),
            'description' => 'nullable|string',
            'icon' => 'nullable|image|mimes:png|max:1024',
            'status' => 'required|string|in:active,inactive',
            'row_number' => 'required|integer|min:0',
        ];
    }

    public function setSymbol(Symbol $symbol)
    {
        $this->symbolModel = $symbol;

        $this->title = $symbol->title;
        $this->symbol = $symbol->symbol;
        $this->description = $symbol->description;
        $this->row_number = $symbol->row_number;
        $this->status = $symbol->status;
    }

    public function store()
    {
        $this->validate();

        $data = [
            'title' => $this->title,
            'symbol' => $this->symbol,
            'row_number' => $this->row_number,
            'description' => $this->description,
            'status' => $this->status,
        ];

        if ($this->icon) {
            $data['icon'] = $this->icon->storePublicly('icons', 'public');
        }

        Symbol::create($data);

        $this->reset();
    }

    public function update()
    {
        $this->validate();

        $data = [
            'title' => $this->title,
            'symbol' => $this->symbol,
            'row_number' => $this->row_number,
            'description' => $this->description,
            'status' => $this->status,
        ];

        if ($this->icon) {
            $data['icon'] = $this->icon->storePublicly('icons', 'public');
        }

        $this->symbolModel->update($data);

        $this->reset('icon');
    }
}
