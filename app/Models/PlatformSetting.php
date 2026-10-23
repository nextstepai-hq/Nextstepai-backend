<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class PlatformSetting extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'platform_settings';

    protected $fillable = [
        'key',
        'value',
        'updated_by',
    ];
}
