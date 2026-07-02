<?php

namespace App\Livewire\Front\Symbol;

use App\Models\Record;
use App\Models\Symbol;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Carbon;

class Records extends Component
{
    use WithPagination;

    public Symbol $symbol;

    public $fromDate;
    public $fromTime = '00:00';
    public $toDate;
    public $toTime = '23:59';

    public function mount($symbol = null)
    {
        $symbolName = $symbol ?: 'BTC';
        $symbolModel = Symbol::where('symbol', $symbolName)->first();

        if (! $symbolModel && $symbolName !== 'BTC') {
            $symbolModel = Symbol::where('symbol', 'BTC')->first();
        }

        if (! $symbolModel) {
            return redirect()->route('symbol.index');
        }

        $this->symbol = $symbolModel;
        $this->fromDate = now()->subDays(7)->format('Y-m-d');
        $this->toDate = now()->format('Y-m-d');
    }

    public function updated($propertyName)
    {
        if (in_array($propertyName, ['fromDate', 'fromTime', 'toDate', 'toTime'])) {
            $this->resetPage();
        }
    }

    #[Layout('components.layouts.app')]
    public function render()
    {
        $query = Record::where('symbol', $this->symbol->symbol);

        if ($this->fromDate) {
            $from = Carbon::parse($this->fromDate . ' ' . $this->fromTime);
            $query->where('created_at', '>=', $from);
        }

        if ($this->toDate) {
            $to = Carbon::parse($this->toDate . ' ' . $this->toTime);
            $query->where('created_at', '<=', $to);
        }

        $records = $query->latest()->paginate(20);

        return view('livewire.front.symbol.records', [
            'records' => $records,
        ]);
    }
}
