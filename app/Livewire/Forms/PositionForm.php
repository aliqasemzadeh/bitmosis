<?php

namespace App\Livewire\Forms;

use App\Models\Position;
use Livewire\Attributes\Validate;
use Livewire\Form;

class PositionForm extends Form
{
    public ?Position $position = null;

    #[Validate('required|string|exists:symbols,symbol')]
    public $symbol = '';

    #[Validate('required|string|in:open,close,liquidated')]
    public $status = 'open';

    #[Validate('required|integer|exists:records,id')]
    public $open_record_id = '';

    #[Validate('nullable|integer|exists:records,id')]
    public $close_record_id = '';

    #[Validate('nullable|integer|exists:records,id')]
    public $liquidated_record_id = '';

    #[Validate('required|numeric')]
    public $profit = 0;

    public function setPosition(Position $position)
    {
        $this->position = $position;

        $this->symbol = $position->symbol;
        $this->status = $position->status;
        $this->open_record_id = $position->open_record_id;
        $this->close_record_id = $position->close_record_id;
        $this->liquidated_record_id = $position->liquidated_record_id;
        $this->profit = $position->profit;
    }

    public function store()
    {
        $this->validate();

        Position::create($this->all());

        $this->reset();
    }

    public function update()
    {
        $this->validate();

        $this->position->update($this->all());
    }
}
