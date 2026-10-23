<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class NotificationTemplate extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'notification_templates';

    protected $fillable = [
        'name',
        'title',
        'message',
        'status',
    ];
}
