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
}
