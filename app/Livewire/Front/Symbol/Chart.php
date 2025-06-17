<?php

namespace App\Livewire\Front\Symbol;

use App\Models\Record;
use App\Models\Symbol;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Layout;
use Livewire\Component;

class Chart extends Component
{
    public string $symbol;
    public Symbol $symbolModel;
    public array $data = [];
    public function mount($symbol)
    {
        $this->symbol = $symbol;
    }

    #[Layout('components.layouts.app')]
    public function render()
    {
        $records = Record::where('symbol', $this->symbol)->latest()->take(config('bitmosis.range_checker') * 72 )->get();
        $this->data = [];
        $n = 0;
        foreach ($records as  $record) {
            $this->data[$n]['price'] = $record->price;
            $this->data[$n]['created_at'] = Carbon::make($record->created_at)->toString();
            $n++;
        }

        $this->data = array_reverse($this->data);
        $this->symbolModel = Symbol::where('symbol', $this->symbol)->first();
        return view('livewire.front.symbol.chart');
    }
}
