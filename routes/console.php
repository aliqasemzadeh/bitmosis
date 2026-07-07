<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

\Illuminate\Support\Facades\Schedule::command('app:dispatch-get-price-records-command')->everyMinute();
\Illuminate\Support\Facades\Schedule::command('app:check-records-send-alert-command')->everyFiveMinutes();
