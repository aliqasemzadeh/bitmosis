<?php

namespace App\Livewire\Front\Dashboard;

use Livewire\Component;

#[Layout('components.layouts.auth')]
class Index extends Component
{
    public array $data = [
        ['date' => '2025-05-09', 'visitors' => 267],
        ['date' => '2025-05-08', 'visitors' => 259],
        ['date' => '2025-05-07', 'visitors' => 269],
    ];
    public function render()
    {
        return view('livewire.front.dashboard.index');
    }
}
