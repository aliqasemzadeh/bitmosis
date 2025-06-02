<?php

namespace App\Livewire\Front\Symbol;

use App\Models\Symbol;
use Flux\Flux;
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
    public $status = 'active';
    public $row_number = 1;

    protected function rules()
    {
        return [
            'title' => 'required|string|max:255',
            'symbol' => 'required|string|max:255|unique:symbols,symbol',
            'description' => 'nullable|string',
            'icon' => 'nullable|image|mimes:png|max:1024',
            'status' => 'required|string|in:active,inactive',
            'row_number' => 'required|integer|min:0',
        ];
    }

    public function create()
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
            $iconPath = $this->icon->storePublicly('icons', 'public');
            $data['icon'] = $iconPath;
        }

        Symbol::create($data);

        $this->reset();
        $this->dispatch('front.symbol.index.render');
        Flux::modal('front.symbol.create.modal')->close();
        Flux::toast('Your changes have been saved.');
    }

    public function render()
    {
        return view('livewire.front.symbol.create');
    }
}
