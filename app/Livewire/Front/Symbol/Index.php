<?php

namespace App\Livewire\Front\Symbol;

use Livewire\Attributes\Layout;
use Livewire\Component;

class Index extends Component
{
    #[Layout('components.layouts.app')]
    public function render()
    {
        $symbols = \App\Models\Symbol::all();
        return view('livewire.front.symbol.index', compact('symbols'));
    }
}
