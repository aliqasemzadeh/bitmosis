<?php

namespace App\Livewire\Front\Position;

use App\Models\Position;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Flux;

class Index extends Component
{
    use WithPagination;

    public $sortBy = 'created_at';
    public $sortDirection = 'desc';

    #[On('refresh-data')]
    public function refresh()
    {
        // Refresh the component
    }

    public function delete(Position $position)
    {
        $position->delete();
        
        Flux::toast(__('bitmosis.delete_success'));
    }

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
            ->with(['symbolRelation', 'openRecord', 'closeRecord', 'liquidatedRecord'])
            ->tap(fn ($query) => $this->sortBy ? $query->orderBy($this->sortBy, $this->sortDirection) : $query)
            ->paginate(config('bitmosis.per_page', 10));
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
