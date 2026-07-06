<?php

namespace App\Livewire\Front\Setting;

use App\Jobs\UpdateProjectJob;
use Flux;
use Livewire\Component;
use Livewire\Attributes\Layout;

class Index extends Component
{
    #[Layout('components.layouts.app')]
    public function render()
    {
        return view('livewire.front.setting.index');
    }

    public function updateProject()
    {
        UpdateProjectJob::dispatch();
        
        Flux::toast(__('lms.update_started'));
    }
}
