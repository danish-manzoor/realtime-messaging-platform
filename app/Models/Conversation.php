<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    protected $fillable = ['sender_id', 'receiver_id', 'updated_at'];

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'receiver_id');
    }

    public function getReceiver(): ?User
    {
        $authId = auth()->id();

        if ($this->sender_id === $authId) {
            return $this->receiver;
        }

        return $this->sender;
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Chat::class);
    }

    public function unreadMessagesCount(): int
    {
        // Cache the count in a temporary attribute to avoid multiple queries
        if (isset($this->attributes['_unread_count'])) {
            return $this->attributes['_unread_count'];
        }

        $count = Chat::where('conversation_id', $this->id)
            ->where('receiver_id', auth()->id())
            ->whereNull('read_at')
            ->count();

        $this->attributes['_unread_count'] = $count;

        return $count;
    }

    public function scopeWhereUser($query, $userId)
    {
        return $query->where(function ($q) use ($userId) {
            $q->where('sender_id', $userId)
                ->orWhere('receiver_id', $userId);
        });
    }
}
