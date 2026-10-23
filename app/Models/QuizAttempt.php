<?php

namespace App\Models;

use App\Casts\MongoArray;
use MongoDB\Laravel\Eloquent\Model;

class QuizAttempt extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'quiz_attempts';

    protected $fillable = [
        'quiz_id',
        'user_id',
        'progress_id',
        'node_id',
        'score',
        'total',
        'percentage',
        'passed',
        'results',
        'completed_at',
    ];

    protected $casts = [
        'score' => 'integer',
        'total' => 'integer',
        'percentage' => 'float',
        'passed' => 'boolean',
        'results' => MongoArray::class,
        'completed_at' => 'datetime',
    ];
}
