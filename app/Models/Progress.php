<?php

namespace App\Models;

use App\Casts\MongoArray;
use MongoDB\Laravel\Eloquent\Model;

class Progress extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'progress';

    protected $fillable = [
        'user_id',
        'roadmap_id',
        'completed_nodes',
        'videos_watched',
        'passed_quizzes',
        'node_activity',
        'practice_tasks',
        'status',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'completed_nodes' => MongoArray::class,
        'videos_watched'  => MongoArray::class,
        'passed_quizzes'  => MongoArray::class,
        'node_activity'   => MongoArray::class,
        'practice_tasks'  => MongoArray::class,
        'started_at'      => 'datetime',
        'completed_at'    => 'datetime',
    ];
}
