<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('positions', function (Blueprint $table) {
            $table->decimal('net_profit', 10, 2)->nullable()->after('profit');
        });

        // Update existing positions
        $feePercentage = (float) config('bitmosis.fee_percentage', 0.1);
        \App\Models\Position::whereIn('status', ['close', 'liquidated'])->each(function ($position) use ($feePercentage) {
            $position->net_profit = $position->profit - ($position->profit * $feePercentage / 100);
            $position->save();
        });
    }

    public function down(): void
    {
        Schema::table('positions', function (Blueprint $table) {
            $table->dropColumn('net_profit');
        });
    }
};
