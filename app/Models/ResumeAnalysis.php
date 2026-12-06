<?php

namespace App\Models;

use App\Casts\MongoArray;
use MongoDB\Laravel\Eloquent\Model;

class ResumeAnalysis extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'resume_analyses';

    protected $fillable = [
        'user_id',
        'target_role',
        'language',
        'status',
        'has_resume',
        'current_skills',
        'required_skills',
        'skill_gaps',
        'industry',
        'experience_level',
        'skill_importance',
        'failure_message',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'has_resume' => 'boolean',
        'current_skills' => MongoArray::class,
        'required_skills' => MongoArray::class,
        'skill_gaps' => MongoArray::class,
        'skill_importance' => MongoArray::class,
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];
}
