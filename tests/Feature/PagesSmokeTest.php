<?php

use App\Models\Position;
use App\Models\Record;
use App\Models\Symbol;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->create());

    Symbol::create([
        'title' => 'Bitcoin',
        'symbol' => 'BTC',
        'row_number' => 1,
        'status' => 'active',
    ]);

    $record = Record::create([
        'symbol' => 'BTC',
        'price' => 100000,
    ]);

    Position::create([
        'symbol' => 'BTC',
        'status' => 'open',
        'open_record_id' => $record->id,
        'profit' => 0,
    ]);
});

test('dashboard page renders', function () {
    $this->get(route('dashboard'))->assertOk();
});

test('symbol index page renders', function () {
    $this->get(route('symbol.index'))->assertOk();
});

test('symbol records page renders', function () {
    $this->get(route('symbol.records', ['symbol' => 'BTC']))->assertOk();
});

test('symbol chart page renders', function () {
    $this->get(route('symbol.chart', ['symbol' => 'BTC']))->assertOk();
});

test('position index page renders', function () {
    $this->get(route('position.index'))->assertOk();
});

test('settings index page renders', function () {
    $this->get(route('settings.index'))->assertOk();
});

test('settings appearance page renders', function () {
    $this->get(route('settings.appearance'))->assertOk();
});

test('symbol can be created from the create modal component', function () {
    Livewire\Livewire::test('symbol.create')
        ->set('title', 'Ethereum')
        ->set('symbol', 'ETH')
        ->set('row_number', 2)
        ->set('status', 'active')
        ->call('create')
        ->assertHasNoErrors();

    expect(Symbol::where('symbol', 'ETH')->exists())->toBeTrue();
});

test('symbol can be updated from the edit modal component', function () {
    $symbol = Symbol::where('symbol', 'BTC')->first();

    Livewire\Livewire::test('symbol.edit')
        ->call('assignData', $symbol->id)
        ->set('title', 'Bitcoin Updated')
        ->call('edit')
        ->assertHasNoErrors();

    expect($symbol->fresh()->title)->toBe('Bitcoin Updated');
});
