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
        Schema::create('positions', function (Blueprint $table) {
            $table->id();
            $table->string('symbol')->index();
            $table->string('status')->default('open')->index(); // open, close, liquidated
            $table->bigInteger('open_record_id')->nullable()->index();
            $table->bigInteger('close_record_id')->nullable()->index();
            $table->bigInteger('liquidated_record_id')->nullable()->index();
            $table->double('profit')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('positions');
    }
};
