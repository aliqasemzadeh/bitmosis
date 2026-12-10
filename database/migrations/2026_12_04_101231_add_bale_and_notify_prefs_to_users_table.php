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
        Schema::table('users', function (Blueprint $table) {
            $table->string('bale_id')->nullable()->unique()->after('mobile');
            $table->boolean('notify_sms')->default(true)->after('bale_id');
            $table->boolean('notify_bale')->default(true)->after('notify_sms');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['bale_id']);
            $table->dropColumn(['bale_id', 'notify_sms', 'notify_bale']);
        });
    }
};
