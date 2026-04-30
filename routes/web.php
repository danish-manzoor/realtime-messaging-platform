<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

require __DIR__ . '/settings.php';

Route::middleware('auth')->group(function () {
    Route::livewire('/users', 'pages::users.index')->name('users');
    Route::livewire('/chat', 'pages::chat.index')->name('chat');
    Route::livewire('/chat/{query}', 'pages::chat.messages')->name('chat.conversation');
    Route::post('/heartbeat', function () {
        auth()->user()->update([
            'is_online' => true,
            'last_seen' => now(),
        ]);

        return response()->noContent();
    });
});
