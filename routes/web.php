<?php

use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;


Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/index');

    Route::get('/settings/index', \App\Livewire\Front\Setting\Index::class)->name('settings.index');
    Volt::route('settings/profile', 'settings.profile')->name('settings.profile');
    Volt::route('settings/password', 'settings.password')->name('settings.password');
    Volt::route('settings/appearance', 'settings.appearance')->name('settings.appearance');


    Route::get('/', \App\Livewire\Front\Dashboard\Index::class)->name('home');
    Route::get('/dashboard', \App\Livewire\Front\Dashboard\Index::class)->name('dashboard');
    Route::get('/dashboard/index', \App\Livewire\Front\Dashboard\Index::class)->name('dashboard.index');
    Route::get('/symbol/index', \App\Livewire\Front\Symbol\Index::class)->name('symbol.index');
    Route::get('/symbol/records/{symbol?}', \App\Livewire\Front\Symbol\Records::class)->name('symbol.records');
    Route::get('/symbol/chart/{symbol}', \App\Livewire\Front\Symbol\Chart::class)->name('symbol.chart');
    Route::get('/position/index', \App\Livewire\Front\Position\Index::class)->name('position.index');


});

require __DIR__.'/auth.php';
