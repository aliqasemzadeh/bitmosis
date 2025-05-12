<?php

namespace App\Livewire\Front\Dashboard;

use App\Models\Record;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Component;

class Index extends Component
{
    public string $symbol = 'BTC';
    public Record $records;
    public array $data;

    #[Layout('components.layouts.app')]
    public function render()
    {
        $records = Record::where('symbol', $this->symbol)->latest()->take(config('bitmosis.range_checker'))->get();
        $n = 0;
        foreach ($records as  $record) {
            $this->data[$n]['price'] = $record->price;
            $this->data[$n]['created_at'] = Carbon::make($record->created_at)->toString();
            $n++;
        }

        $this->data = array_reverse($this->data);
        return view('livewire.front.dashboard.index');
    }
}
