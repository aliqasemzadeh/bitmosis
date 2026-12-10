<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('positions', function (Blueprint $table) {
            $table->renameColumn('trade_amount_in', 'buy_amount_in');
            $table->renameColumn('trade_amount_out', 'buy_amount_out');
        });

        Schema::table('positions', function (Blueprint $table) {
            $table->string('sell_amount_in')->nullable()->after('buy_amount_out');
            $table->string('sell_amount_out')->nullable()->after('sell_amount_in');
        });
    }

    public function down(): void
    {
        Schema::table('positions', function (Blueprint $table) {
            $table->dropColumn(['sell_amount_in', 'sell_amount_out']);
        });

        Schema::table('positions', function (Blueprint $table) {
            $table->renameColumn('buy_amount_in', 'trade_amount_in');
            $table->renameColumn('buy_amount_out', 'trade_amount_out');
        });
    }
};
