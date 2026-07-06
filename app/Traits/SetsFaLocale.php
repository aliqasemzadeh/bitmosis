<?php

namespace App\Traits;

use Illuminate\Support\Facades\App;

trait SetsFaLocale
{
    /**
     * Set the application locale to Persian.
     */
    protected function setFaLocale(): void
    {
        App::setLocale('fa');
    }

    /**
     * Convert English numbers to Persian.
     */
    protected function faNum($number): string
    {
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace($en, $fa, (string) $number);
    }
}
