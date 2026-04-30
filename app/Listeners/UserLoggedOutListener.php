<?php

namespace App\Listeners;

use App\Events\UserPresenceEvent;
use Illuminate\Auth\Events\Logout;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class UserLoggedOutListener
{
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(Logout $event): void
    {
        $event->user->update([
            'is_online' => false,
            'last_seen' => now(),
        ]);

        broadcast(new UserPresenceEvent($event->user, 'offline'));
    }
}
