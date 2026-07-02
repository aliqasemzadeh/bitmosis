<?php

namespace App\Livewire\Front\Dashboard;

use App\Models\Record;
use App\Models\Position;
use App\Models\Symbol;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Index extends Component
{
    public string $symbol = 'BTC';
    public array $data = [];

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

    #[Computed]
    public function activeSymbols()
    {
        return Symbol::where('status', 'active')->orderBy('row_number')->get();
    }

    #[Layout('components.layouts.app')]
    public function render()
    {
        $records = Record::where('symbol', $this->symbol)->latest()->take(config('bitmosis.range_checker', 100))->get();
        $this->data = [];
        foreach ($records as  $record) {
            $this->data[] = [
                'price' => $record->price,
                'created_at' => Carbon::make($record->created_at)->toString(),
            ];
        }

        $this->data = array_reverse($this->data);
        return view('livewire.front.dashboard.index');
    }
}
