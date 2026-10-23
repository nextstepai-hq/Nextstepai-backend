<?php

namespace App\Models;

use App\Casts\MongoArray;
use MongoDB\Laravel\Eloquent\Model;

class Skill extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'skills';

    protected $fillable = [
        'name',
        'description',
        'category',
        'proficiency_levels',
        'career_role_ids',
        'status',
    ];

    protected $casts = [
        'proficiency_levels' => MongoArray::class,
        'career_role_ids' => MongoArray::class,
    ];
}
