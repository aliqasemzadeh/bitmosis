<?php

use App\Http\Controllers\Webhook\BaleWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/bale/{secret}', BaleWebhookController::class)
    ->name('webhooks.bale');
