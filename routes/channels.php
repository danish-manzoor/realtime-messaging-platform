<?php

use App\Models\Conversation;
use Illuminate\Support\Facades\Broadcast;

// Private channel for chat messages
Broadcast::channel('chat.{receiverId}', function ($user, $receiverId) {
    return (int) $user->id === (int) $receiverId;
});

//presence channel for online status
Broadcast::channel('online', function ($user) {
    return ['id' => $user->id, 'name' => $user->name];
});


// For UserTypingEvent (conversation-specific)
Broadcast::channel('conversation.{conversationId}', function ($user, $conversationId) {
    return Conversation::where('id', $conversationId)
        ->where(function ($q) use ($user) {
            $q->where('sender_id', $user->id)
                ->orWhere('receiver_id', $user->id);
        })->exists();
});
