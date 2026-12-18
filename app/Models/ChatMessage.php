<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

/**
 * One message in a Career Copilot conversation. role is "user" or "assistant".
 * user_id is stored alongside conversation_id so every lookup can be scoped to
 * the owner without trusting the conversation id alone.
 */
class ChatMessage extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'chat_messages';

    protected $fillable = [
        'conversation_id',
        'user_id',
        'role',
        'content',
    ];
}
