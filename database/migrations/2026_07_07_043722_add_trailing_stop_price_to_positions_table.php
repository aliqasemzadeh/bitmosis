<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('positions', function (Blueprint $table) {
            // Tracks the highest price seen since position entry (used for trailing stop).
            // Null = not yet initialized (will be set to open_price on first tick after open).
            $table->double('trailing_stop_price')->nullable()->after('profit');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('positions', function (Blueprint $table) {
            $table->dropColumn('trailing_stop_price');
        });
    }
};
