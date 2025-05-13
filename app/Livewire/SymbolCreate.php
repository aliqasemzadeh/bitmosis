<?php

namespace App\Livewire;

use App\Models\Symbol;
use Livewire\Component;
use Illuminate\Support\Facades\Validator;

class SymbolCreate extends Component
{
    public $code = '';
    public $name = '';
    public $description = '';
    public $active = true;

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
                'code' => 'required|string|max:255|unique:symbols,code',
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
                'active' => 'boolean',
            ]
        )->validate();

        Symbol::create($validated);

        session()->flash('message', 'Symbol created successfully.');

        return redirect()->route('symbols.index');
    }

    public function render()
    {
        return view('livewire.symbol-create');
    }
}
