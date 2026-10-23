<?php

namespace App\Models;

use App\Casts\MongoArray;
use MongoDB\Laravel\Eloquent\Model;

class AdminAuditLog extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'admin_audit_logs';

    protected $fillable = [
        'actor_id',
        'action',
        'subject_type',
        'subject_id',
        'metadata',
        'created_at',
    ];

    protected $casts = [
        'metadata' => MongoArray::class,
        'created_at' => 'datetime',
    ];
}
