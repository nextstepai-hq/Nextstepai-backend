<?php

namespace App\Models;

use App\Casts\MongoArray;
use MongoDB\Laravel\Eloquent\Model;

class RoadmapTemplate extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'roadmap_templates';

    protected $fillable = [
        'title',
        'target_role',
        'description',
        'experience_level',
        'stages',
        'status',
    ];

    protected $casts = [
        'stages' => MongoArray::class,
    ];
}
