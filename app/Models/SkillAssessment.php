<?php

namespace App\Models;

use App\Casts\MongoArray;
use MongoDB\Laravel\Eloquent\Model;

class SkillAssessment extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'skill_assessments';

    protected $fillable = [
        'user_id',
        'target_role',
        'industry',
        'experience_level',
        'language',
        'skills',
        'questions',
        'status',
        'result',
        'completed_at',
    ];

    protected $casts = [
        'skills' => MongoArray::class,
        'questions' => MongoArray::class,
        'result' => MongoArray::class,
        'completed_at' => 'datetime',
    ];
}
