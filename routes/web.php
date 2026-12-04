<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/index');

    Route::livewire('/settings/index', 'pages::front.setting.index')->name('settings.index');
    Route::livewire('/settings/user', 'pages::front.setting.user')->name('settings.user');
    Route::livewire('/settings/profile', 'pages::settings.profile')->name('settings.profile');
    Route::livewire('/settings/password', 'pages::settings.password')->name('settings.password');
    Route::livewire('/settings/appearance', 'pages::settings.appearance')->name('settings.appearance');

    Route::livewire('/', 'pages::front.dashboard.index')->name('home');
    Route::livewire('/dashboard', 'pages::front.dashboard.index')->name('dashboard');
    Route::livewire('/dashboard/index', 'pages::front.dashboard.index')->name('dashboard.index');
    Route::livewire('/symbol/index', 'pages::front.symbol.index')->name('symbol.index');
    Route::livewire('/symbol/records/{symbol?}', 'pages::front.symbol.records')->name('symbol.records');
    Route::livewire('/symbol/chart/{symbol}', 'pages::front.symbol.chart')->name('symbol.chart');
    Route::livewire('/position/index', 'pages::front.position.index')->name('position.index');
});

require __DIR__.'/auth.php';
