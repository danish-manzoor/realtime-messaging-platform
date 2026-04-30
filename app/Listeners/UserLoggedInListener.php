<?php

namespace App\Listeners;

use App\Events\MessageReadEvent;
use App\Events\UserPresenceEvent;
use App\Models\Chat;
use Illuminate\Auth\Events\Login;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Log;

class UserLoggedInListener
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
    public function handle(Login $event): void
    {
        $user = $event->user;

        $user->update([
            'is_online' => true,
            'last_seen' => now(),
        ]);

        //Mark all undelivered messages as delivered on login
        $this->markUndeliveredMessages($user);

        broadcast(new UserPresenceEvent($user, 'online'));
    }


    private function markUndeliveredMessages($user): void
    {
        $undeliveredMessages = Chat::where('receiver_id', $user->id)
            ->whereNull('delivered_at')
            ->get();

        if ($undeliveredMessages->isEmpty()) {
            return;
        }

        $conversationSenders = [];

        foreach ($undeliveredMessages as $message) {
            $message->update(['delivered_at' => now()]);

            $key = $message->conversation_id . '_' . $message->sender_id;
            if (!isset($conversationSenders[$key])) {
                $conversationSenders[$key] = [
                    'conversation_id' => $message->conversation_id,
                    'sender_id' => $message->sender_id,
                ];
            }
        }

        foreach ($conversationSenders as $item) {
            broadcast(new MessageReadEvent(
                $item['conversation_id'],
                $item['sender_id'],
                'delivered'
            ));
        }
    }
}
