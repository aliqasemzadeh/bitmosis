<?php

use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::get('/', \App\Livewire\Front\Dashboard\Index::class)->name('home');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Volt::route('settings/profile', 'settings.profile')->name('settings.profile');
    Volt::route('settings/password', 'settings.password')->name('settings.password');
    Volt::route('settings/appearance', 'settings.appearance')->name('settings.appearance');

    // Symbol routes
    Route::get('/symbols', \App\Livewire\SymbolIndex::class)->name('symbols.index');
    Route::get('/symbols/create', \App\Livewire\SymbolCreate::class)->name('symbols.create');
    Route::get('/symbols/{symbol}/edit', \App\Livewire\SymbolEdit::class)->name('symbols.edit');
    Route::delete('/symbols/{symbol}', function (\App\Models\Symbol $symbol) {
        $symbol->delete();
        session()->flash('message', 'Symbol deleted successfully.');
        return redirect()->route('symbols.index');
    })->name('symbols.destroy');
});

require __DIR__.'/auth.php';
