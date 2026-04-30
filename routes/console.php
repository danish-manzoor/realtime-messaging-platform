<?php

use App\Events\UserPresenceEvent;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


// Mark users offline if no heartbeat received in last 2 minutes
Schedule::call(function () {
    $offlineUsers = User::where('is_online', true)
        ->where('last_seen', '<', now()->subMinutes(2))
        ->get();

    foreach ($offlineUsers as $user) {
        $user->update([
            'is_online' => false,
            'last_seen' => now(),
        ]);

        broadcast(new UserPresenceEvent($user, 'offline'));
    }
})->everyMinute();
