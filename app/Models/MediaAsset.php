<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class MediaAsset extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'media_assets';

    protected $fillable = [
        'original_name',
        'stored_path',
        'mime_type',
        'size',
        'usage',
        'uploaded_by',
    ];

    protected $casts = [
        'size' => 'integer',
    ];
}
