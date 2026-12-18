<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

/**
 * A Career Copilot conversation. Always owned by exactly one user (user_id is
 * the string form of the authenticated user's _id, as in the other collections).
 */
class ChatConversation extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'chat_conversations';

    protected $fillable = [
        'user_id',
        'title',
        'message_count',
        'last_message_at',
    ];

    protected $casts = [
        'message_count' => 'integer',
        'last_message_at' => 'datetime',
    ];
}
