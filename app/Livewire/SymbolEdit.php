<?php

namespace App\Livewire;

use App\Models\Symbol;
use Livewire\Component;
use Illuminate\Support\Facades\Validator;

class SymbolEdit extends Component
{
    public Symbol $symbol;
    public $code = '';
    public $name = '';
    public $description = '';
    public $active = true;

    public function mount(Symbol $symbol)
    {
        $this->symbol = $symbol;
        $this->code = $symbol->code;
        $this->name = $symbol->name;
        $this->description = $symbol->description;
        $this->active = $symbol->active;
    }

    public function save()
    {
        $validated = Validator::make(
            [
                'code' => $this->code,
                'name' => $this->name,
                'description' => $this->description,
                'active' => $this->active,
            ],
            [
                'code' => 'required|string|max:255|unique:symbols,code,' . $this->symbol->id,
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
                'active' => 'boolean',
            ]
        )->validate();

        $this->symbol->update($validated);

        session()->flash('message', 'Symbol updated successfully.');

        return redirect()->route('symbols.index');
    }

    public function render()
    {
        return view('livewire.symbol-edit');
    }
}
