<?php

namespace App\Livewire\Front\Position;

use App\Models\Position;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Computed;

class Index extends Component
{
    use WithPagination;

    public $sortBy = 'created_at';
    public $sortDirection = 'desc';

    public function sort($column)
    {
        if ($this->sortBy === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDirection = 'asc';
        }
    }

    #[Computed]
    public function positions()
    {
        return Position::query()
            ->with(['openRecord', 'closeRecord', 'liquidatedRecord'])
            ->tap(fn ($query) => $this->sortBy ? $query->orderBy($this->sortBy, $this->sortDirection) : $query)
            ->paginate(10);
    }

    #[Computed]
    public function stats()
    {
        return [
            'total' => Position::count(),
            'success' => Position::where('status', 'close')->count(),
            'failed' => Position::where('status', 'liquidated')->count(),
            'open' => Position::where('status', 'open')->count(),
        ];
    }

    #[Layout('components.layouts.app')]
    public function render()
    {
        return view('livewire.front.position.index');
    }
}
