<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Chat extends Model
{
    protected $fillable = ['conversation_id', 'sender_id', 'receiver_id', 'reat_at', 'delivered_at', 'sender_deleted_at', 'receiver_deleted_at', 'body'];
    protected $casts = [
        'read_at' => 'datetime',
        'delivered_at' => 'datetime',
        'sender_deleted_at' => 'datetime',
        'receiver_deleted_at' => 'datetime',
    ];


    //Single tick — sent but not delivered
    public function isSent(): bool
    {
        return is_null($this->delivered_at) && is_null($this->read_at);
    }

    //Double tick — delivered but not read
    public function isDelivered(): bool
    {
        return !is_null($this->delivered_at) && is_null($this->read_at);
    }

    // Blue tick — read
    public function isRead(): bool
    {
        return !is_null($this->read_at);
    }
}
