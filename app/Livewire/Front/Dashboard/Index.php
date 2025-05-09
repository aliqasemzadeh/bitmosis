<?php

namespace App\Livewire\Front\Dashboard;

use Livewire\Attributes\Layout;
use Livewire\Component;

class Index extends Component
{
    public array $data = [
        ['date' => '2025-05-09', 'visitors' => 267],
        ['date' => '2025-05-08', 'visitors' => 259],
        ['date' => '2025-05-07', 'visitors' => 269],
    ];

    #[Layout('components.layouts.auth')]
    public function render()
    {
        return view('livewire.front.dashboard.index');
    }
}
