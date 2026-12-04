<?php

use App\Jobs\GetPriceRecordJob;
use App\Models\Record;
use App\Models\Symbol;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    Symbol::create([
        'title' => 'Bitcoin',
        'symbol' => 'BTC',
        'row_number' => 1,
        'status' => 'active',
    ]);
});

function fakeBtcTokenPayload(): array
{
    return [
        [
            'symbol' => 'BTC',
            'display' => 'allBTC',
            'price' => 51874.64,
            'liquidity' => 569041.97711966,
        ],
        [
            'symbol' => 'BTC',
            'display' => 'btc',
            'price' => null,
            'liquidity' => 0,
        ],
        [
            'symbol' => 'BTC',
            'display' => 'bitcosmos',
            'price' => null,
            'liquidity' => 0,
        ],
    ];
}

test('get price record job falls back when preferred row price is null', function () {
    Http::fake([
        'public-osmosis-api.numia.xyz/tokens/v2/BTC' => Http::response(fakeBtcTokenPayload()),
    ]);

    (new GetPriceRecordJob('BTC'))->handle();

    $record = Record::where('symbol', 'BTC')->latest('id')->first();

    expect($record)->not->toBeNull()
        ->and((float) $record->price)->toBe(51874.64);
});

test('get price record job uses preferred row when price is present', function () {
    Symbol::where('symbol', 'BTC')->update(['row_number' => 0]);

    Http::fake([
        'public-osmosis-api.numia.xyz/tokens/v2/BTC' => Http::response(fakeBtcTokenPayload()),
    ]);

    (new GetPriceRecordJob('BTC'))->handle();

    $record = Record::where('symbol', 'BTC')->latest('id')->first();

    expect($record)->not->toBeNull()
        ->and((float) $record->price)->toBe(51874.64);
});

test('get price record job skips insert when no price is available', function () {
    Http::fake([
        'public-osmosis-api.numia.xyz/tokens/v2/BTC' => Http::response([
            ['symbol' => 'BTC', 'price' => null],
            ['symbol' => 'BTC', 'price' => null],
        ]),
    ]);

    (new GetPriceRecordJob('BTC'))->handle();

    expect(Record::where('symbol', 'BTC')->count())->toBe(0);
});
