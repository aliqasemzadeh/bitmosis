<?php

use App\Jobs\CheckRecordsSendAlertJob;
use App\Jobs\TradeHelper\BuySymbolJob;
use App\Jobs\TradeHelper\SaleSymbolJob;
use App\Jobs\TradeHelper\TestOsmosisSwapJob;
use App\Models\Position;
use App\Models\Record;
use App\Models\Symbol;
use App\Services\Osmosis\OsmosisSwapService;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Process;

beforeEach(function () {
    Symbol::create([
        'title' => 'Bitcoin',
        'symbol' => 'BTC',
        'row_number' => 1,
        'status' => 'active',
    ]);
});

test('osmosis swap service skips process when auto trade is disabled', function () {
    config(['bitmosis.auto_trade.enabled' => false]);

    Process::fake();

    $result = app(OsmosisSwapService::class)->swap('buy');

    expect($result)->toMatchArray([
        'ok' => false,
        'error' => 'auto_trade_disabled',
    ]);

    Process::assertNothingRan();
});

test('buy symbol job returns early when auto trade is disabled', function () {
    config(['bitmosis.auto_trade.enabled' => false]);

    Process::fake();

    $record = Record::create(['symbol' => 'BTC', 'price' => 90000]);
    $position = Position::create([
        'symbol' => 'BTC',
        'status' => 'open',
        'open_record_id' => $record->id,
    ]);

    (new BuySymbolJob($position->id))->handle(app(OsmosisSwapService::class));

    Process::assertNothingRan();
    expect($position->fresh()->buy_tx_hash)->toBeNull();
});

test('opening a position dispatches buy symbol job', function () {
    Bus::fake();

    config([
        'bitmosis.confirmation_candles' => 2,
        'bitmosis.range_checker' => 10,
        'bitmosis.ema_period' => 3,
        'bitmosis.min_bounce_pct' => 0.15,
        'bitmosis.entry_cooldown_records' => 0,
    ]);

    // Newest-first query becomes [102, 101, 100]: rising confirmation from dip at min
    // Bounce 2%, EMA(3)=101, latest 102 > EMA
    Record::create(['symbol' => 'BTC', 'price' => 100]);
    Record::create(['symbol' => 'BTC', 'price' => 101]);
    Record::create(['symbol' => 'BTC', 'price' => 102]);

    (new CheckRecordsSendAlertJob('BTC'))->handle();

    expect(Position::where('symbol', 'BTC')->where('status', 'open')->exists())->toBeTrue();

    Bus::assertDispatched(BuySymbolJob::class);
});

test('does not open a position with a single record', function () {
    Bus::fake();

    config([
        'bitmosis.confirmation_candles' => 2,
        'bitmosis.range_checker' => 10,
        'bitmosis.ema_period' => 3,
        'bitmosis.min_bounce_pct' => 0.15,
        'bitmosis.entry_cooldown_records' => 0,
    ]);

    Record::create(['symbol' => 'BTC', 'price' => 100]);

    (new CheckRecordsSendAlertJob('BTC'))->handle();

    expect(Position::where('symbol', 'BTC')->exists())->toBeFalse();
    Bus::assertNotDispatched(BuySymbolJob::class);
});

test('does not open a position when bounce is below minimum', function () {
    Bus::fake();

    config([
        'bitmosis.confirmation_candles' => 2,
        'bitmosis.range_checker' => 10,
        'bitmosis.ema_period' => 3,
        'bitmosis.min_bounce_pct' => 0.15,
        'bitmosis.entry_cooldown_records' => 0,
    ]);

    // Rising from dip but bounce only 0.1% < 0.15%
    Record::create(['symbol' => 'BTC', 'price' => 100]);
    Record::create(['symbol' => 'BTC', 'price' => 100.05]);
    Record::create(['symbol' => 'BTC', 'price' => 100.1]);

    (new CheckRecordsSendAlertJob('BTC'))->handle();

    expect(Position::where('symbol', 'BTC')->exists())->toBeFalse();
    Bus::assertNotDispatched(BuySymbolJob::class);
});

test('does not open a position when price is below EMA', function () {
    Bus::fake();

    config([
        'bitmosis.confirmation_candles' => 2,
        'bitmosis.range_checker' => 10,
        'bitmosis.ema_period' => 3,
        'bitmosis.min_bounce_pct' => 0.15,
        'bitmosis.entry_cooldown_records' => 0,
    ]);

    // Dip+rise confirmed, but latest stays below EMA after prior higher prices
    Record::create(['symbol' => 'BTC', 'price' => 105]);
    Record::create(['symbol' => 'BTC', 'price' => 104]);
    Record::create(['symbol' => 'BTC', 'price' => 100]);
    Record::create(['symbol' => 'BTC', 'price' => 100.2]);
    Record::create(['symbol' => 'BTC', 'price' => 100.4]);

    (new CheckRecordsSendAlertJob('BTC'))->handle();

    expect(Position::where('symbol', 'BTC')->exists())->toBeFalse();
    Bus::assertNotDispatched(BuySymbolJob::class);
});

test('does not open a position during entry cooldown', function () {
    Bus::fake();

    config([
        'bitmosis.confirmation_candles' => 2,
        'bitmosis.range_checker' => 10,
        'bitmosis.ema_period' => 3,
        'bitmosis.min_bounce_pct' => 0.15,
        'bitmosis.entry_cooldown_records' => 5,
    ]);

    $exitRecord = Record::create(['symbol' => 'BTC', 'price' => 99]);
    Position::create([
        'symbol' => 'BTC',
        'status' => 'close',
        'open_record_id' => $exitRecord->id,
        'close_record_id' => $exitRecord->id,
        'profit' => 1,
        'net_profit' => 0.9,
    ]);

    // Valid buy setup, but only 3 records after exit (< cooldown 5)
    Record::create(['symbol' => 'BTC', 'price' => 100]);
    Record::create(['symbol' => 'BTC', 'price' => 101]);
    Record::create(['symbol' => 'BTC', 'price' => 102]);

    (new CheckRecordsSendAlertJob('BTC'))->handle();

    expect(Position::where('symbol', 'BTC')->where('status', 'open')->exists())->toBeFalse();
    Bus::assertNotDispatched(BuySymbolJob::class);
});

test('does not close on period high without profit or trailing stop', function () {
    Bus::fake();

    config([
        'bitmosis.confirmation_candles' => 2,
        'bitmosis.range_checker' => 10,
        'bitmosis.profit_target' => 1.0,
        'bitmosis.quick_profit_target' => 0,
        'bitmosis.fee_percentage' => 0.05,
    ]);

    $openRecord = Record::create(['symbol' => 'BTC', 'price' => 100]);
    $position = Position::create([
        'symbol' => 'BTC',
        'status' => 'open',
        'open_record_id' => $openRecord->id,
    ]);

    // Latest is period high with net profit > 0 but below profit_target
    // Old logic would close on sell-at-high; new logic keeps position open
    Record::create(['symbol' => 'BTC', 'price' => 99]);
    Record::create(['symbol' => 'BTC', 'price' => 100.5]); // +0.5% gross → +0.4% net

    (new CheckRecordsSendAlertJob('BTC'))->handle();

    expect($position->fresh()->status)->toBe('open');
    Bus::assertNotDispatched(SaleSymbolJob::class);
});

test('closing a position dispatches sale symbol job', function () {
    Bus::fake();

    config([
        'bitmosis.confirmation_candles' => 2,
        'bitmosis.range_checker' => 10,
        'bitmosis.profit_target' => 1.0,
        'bitmosis.quick_profit_target' => 0,
        'bitmosis.fee_percentage' => 0.05,
    ]);

    $openRecord = Record::create(['symbol' => 'BTC', 'price' => 100]);
    $position = Position::create([
        'symbol' => 'BTC',
        'status' => 'open',
        'open_record_id' => $openRecord->id,
    ]);

    // Falling prices then a profitable latest tick (not a buy reversal)
    Record::create(['symbol' => 'BTC', 'price' => 99]);
    Record::create(['symbol' => 'BTC', 'price' => 98]);
    Record::create(['symbol' => 'BTC', 'price' => 102]); // +2% gross → +1.9% net >= profit_target

    (new CheckRecordsSendAlertJob('BTC'))->handle();

    $position->refresh();

    expect($position->status)->toBe('close')
        ->and($position->profit)->toEqual(2.0)
        ->and($position->net_profit)->toEqual(1.9);

    Bus::assertDispatched(SaleSymbolJob::class, fn (SaleSymbolJob $job) => $job->positionId === $position->id);
});

test('net profit subtracts round trip fees from gross profit', function () {
    config(['bitmosis.fee_percentage' => 0.05]);

    expect(Position::roundTripFeePercentage())->toBe(0.1)
        ->and(Position::netProfitFromGross(0.1))->toBe(0.0)
        ->and(Position::netProfitFromGross(0.25))->toBe(0.15);
});

test('does not close on quick profit when gross is positive but net is not', function () {
    Bus::fake();

    config([
        'bitmosis.confirmation_candles' => 2,
        'bitmosis.range_checker' => 10,
        'bitmosis.profit_target' => 1.0,
        'bitmosis.quick_profit_target' => 0.1,
        'bitmosis.fee_percentage' => 0.05, // round-trip 0.1%
    ]);

    $openRecord = Record::create(['symbol' => 'BTC', 'price' => 100]);
    $position = Position::create([
        'symbol' => 'BTC',
        'status' => 'open',
        'open_record_id' => $openRecord->id,
    ]);

    // +0.1% gross looks like quick profit, but net after fees is 0
    Record::create(['symbol' => 'BTC', 'price' => 99]);
    Record::create(['symbol' => 'BTC', 'price' => 98]);
    Record::create(['symbol' => 'BTC', 'price' => 100.1]);

    (new CheckRecordsSendAlertJob('BTC'))->handle();

    expect($position->fresh()->status)->toBe('open');
    Bus::assertNotDispatched(SaleSymbolJob::class);
});

test('closes on quick profit only after net target clears fees', function () {
    Bus::fake();

    config([
        'bitmosis.confirmation_candles' => 2,
        'bitmosis.range_checker' => 10,
        'bitmosis.profit_target' => 1.0,
        'bitmosis.quick_profit_target' => 0.1,
        'bitmosis.fee_percentage' => 0.05, // round-trip 0.1%
    ]);

    $openRecord = Record::create(['symbol' => 'BTC', 'price' => 100]);
    $position = Position::create([
        'symbol' => 'BTC',
        'status' => 'open',
        'open_record_id' => $openRecord->id,
    ]);

    // +0.25% gross → +0.15% net >= quick_profit_target 0.1
    Record::create(['symbol' => 'BTC', 'price' => 99]);
    Record::create(['symbol' => 'BTC', 'price' => 98]);
    Record::create(['symbol' => 'BTC', 'price' => 100.25]);

    (new CheckRecordsSendAlertJob('BTC'))->handle();

    $position->refresh();

    expect($position->status)->toBe('close')
        ->and($position->net_profit)->toEqual(0.15);

    Bus::assertDispatched(SaleSymbolJob::class);
});

test('buy symbol job stores tx hash when swap succeeds', function () {
    config(['bitmosis.auto_trade.enabled' => true]);

    Process::fake([
        '*' => Process::result(json_encode([
            'ok' => true,
            'txHash' => 'ABC123',
            'amountIn' => '1000000',
            'amountOutEstimated' => '10',
        ])),
    ]);

    $record = Record::create(['symbol' => 'BTC', 'price' => 90000]);
    $position = Position::create([
        'symbol' => 'BTC',
        'status' => 'open',
        'open_record_id' => $record->id,
    ]);

    (new BuySymbolJob($position->id))->handle(app(OsmosisSwapService::class));

    $position->refresh();

    expect($position->buy_tx_hash)->toBe('ABC123')
        ->and($position->buy_amount_in)->toBe('1000000')
        ->and($position->buy_amount_out)->toBe('10');
});

test('sale symbol job stores sell amounts when swap succeeds', function () {
    config(['bitmosis.auto_trade.enabled' => true]);

    Process::fake([
        '*' => Process::result(json_encode([
            'ok' => true,
            'txHash' => 'SELL456',
            'amountIn' => '10',
            'amountOutEstimated' => '1100000',
        ])),
    ]);

    $record = Record::create(['symbol' => 'BTC', 'price' => 90000]);
    $position = Position::create([
        'symbol' => 'BTC',
        'status' => 'close',
        'open_record_id' => $record->id,
        'close_record_id' => $record->id,
        'buy_amount_in' => '1000000',
        'buy_amount_out' => '10',
    ]);

    (new SaleSymbolJob($position->id))->handle(app(OsmosisSwapService::class));

    $position->refresh();

    expect($position->sell_tx_hash)->toBe('SELL456')
        ->and($position->sell_amount_in)->toBe('10')
        ->and($position->sell_amount_out)->toBe('1100000')
        ->and($position->buy_amount_in)->toBe('1000000');
});

test('osmosis swap service passes amount in env when provided', function () {
    config(['bitmosis.auto_trade.enabled' => true]);

    Process::fake([
        '*' => Process::result(json_encode([
            'ok' => true,
            'txHash' => 'TEST123',
            'amountIn' => '1000000',
            'amountOutEstimated' => '5',
        ])),
    ]);

    $result = app(OsmosisSwapService::class)->swap('buy', '1000000');

    expect($result)->toMatchArray([
        'ok' => true,
        'txHash' => 'TEST123',
        'amountIn' => '1000000',
    ]);

    Process::assertRan(function ($process) {
        return in_array('buy', $process->command, true);
    });
});

test('test osmosis swap job buys then sells', function () {
    config(['bitmosis.auto_trade.enabled' => true]);

    Process::fake([
        '*' => Process::sequence()
            ->push(Process::result(json_encode([
                'ok' => true,
                'direction' => 'buy',
                'txHash' => 'BUY123',
                'amountIn' => '1000000',
                'amountOutEstimated' => '42',
            ])))
            ->push(Process::result(json_encode([
                'ok' => true,
                'direction' => 'sell',
                'txHash' => 'SELL123',
                'amountIn' => '42',
                'amountOutEstimated' => '999000',
            ]))),
    ]);

    (new TestOsmosisSwapJob('1000000'))
        ->handle(app(OsmosisSwapService::class));

    Process::assertRanTimes(fn () => true, times: 2);
});
