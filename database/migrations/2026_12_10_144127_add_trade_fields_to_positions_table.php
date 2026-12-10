<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('positions', function (Blueprint $table) {
            $table->string('buy_tx_hash')->nullable()->after('trailing_stop_price');
            $table->string('sell_tx_hash')->nullable()->after('buy_tx_hash');
            $table->string('trade_amount_in')->nullable()->after('sell_tx_hash');
            $table->string('trade_amount_out')->nullable()->after('trade_amount_in');
        });
    }

    public function down(): void
    {
        Schema::table('positions', function (Blueprint $table) {
            $table->dropColumn([
                'buy_tx_hash',
                'sell_tx_hash',
                'trade_amount_in',
                'trade_amount_out',
            ]);
        });
    }
};
