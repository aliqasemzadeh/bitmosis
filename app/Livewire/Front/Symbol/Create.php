<?php

namespace App\Livewire\Front\Symbol;

use App\Models\Symbol;
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Storage;

class Create extends Component
{
    use WithFileUploads;

    public $title;
    public $symbol;
    public $description;
    public $icon;

    protected function rules()
    {
        return [
            'title' => 'required|string|max:255',
            'symbol' => 'required|string|max:255|unique:symbols,symbol',
            'description' => 'nullable|string',
            'icon' => 'nullable|image|mimes:png|max:1024',
        ];
    }

    public function create()
    {
        $this->validate();

        $data = [
            'title' => $this->title,
            'symbol' => $this->symbol,
            'description' => $this->description,
            'status' => 'active',
        ];

        if ($this->icon) {
            $iconPath = $this->icon->store('icons', 'public');
            $data['icon'] = $iconPath;
        }

        Symbol::create($data);

        $this->reset(['title', 'symbol', 'description', 'icon']);
        $this->dispatch('symbol-created');
        $this->dispatch('close-modal', 'front.symbol.create.modal');
    }

    public function render()
    {
        return view('livewire.front.symbol.create');
    }
}
