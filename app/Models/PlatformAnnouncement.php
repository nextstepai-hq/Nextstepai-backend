<?php

namespace App\Models;

use App\Casts\MongoArray;
use MongoDB\Laravel\Eloquent\Model;

class PlatformAnnouncement extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'platform_announcements';

    protected $fillable = [
        'title',
        'message',
        'audience',
        'user_ids',
        'status',
        'created_by',
        'published_at',
    ];

    protected $casts = [
        'user_ids' => MongoArray::class,
        'published_at' => 'datetime',
    ];
}
