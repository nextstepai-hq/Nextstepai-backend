<?php

namespace App\Models;

use App\Casts\MongoArray;
use MongoDB\Laravel\Eloquent\Model;

class CareerRole extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'career_roles';

    protected $fillable = [
        'title',
        'description',
        'category',
        'experience_level',
        'required_skills',
        'recommended_skills',
        'learning_resources',
        'status',
    ];

    protected $casts = [
        'required_skills' => MongoArray::class,
        'recommended_skills' => MongoArray::class,
        'learning_resources' => MongoArray::class,
    ];
}
