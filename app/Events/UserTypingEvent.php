<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Queue\SerializesModels;
use Log;

class UserTypingEvent implements ShouldBroadcastNow
{
    use SerializesModels;

    public function __construct(
        public int $conversationId,
        public int $senderId,
        public string $senderName,
        public bool $isTyping
    ) {
    }

    public function broadcastOn(): array
    {
        return [new PrivateChannel("conversation.{$this->conversationId}")];
    }

    public function broadcastAs(): string
    {
        return 'UserTypingEvent';
    }

    public function broadcastWith(): array
    {
        Log::info("Broadcasting typing status: " . ($this->isTyping ? 'typing...' : 'stopped typing'));
        return [
            'conversation_id' => $this->conversationId,
            'sender_id' => $this->senderId,
            'sender_name' => $this->senderName,
            'is_typing' => $this->isTyping,
        ];
    }
}
