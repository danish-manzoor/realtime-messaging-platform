<?php

namespace App\Listeners;

use App\Events\MessageReadEvent;
use App\Events\MessageSendEvent;
use App\Models\User;

class MessageSentListener
{
    public function handle(MessageSendEvent $event): void
    {
        $receiver = User::find($event->receiverId);

        // ✅ If receiver is already online, mark as delivered instantly
        if ($receiver && $receiver->is_online) {
            $message = $event->message;

            if (is_null($message->delivered_at)) {
                $message->update(['delivered_at' => now()]);

                broadcast(new MessageReadEvent(
                    $event->conversation->id,
                    $event->user->id, // notify the sender
                    'delivered'
                ));
            }
        }
    }
}
