<?php

namespace App\Models;

use App\Casts\MongoArray;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use MongoDB\Laravel\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens;

    protected $connection = 'mongodb';
    protected $collection = 'users';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'status',
        'google_id',
        'avatar',
        'domain',
        'skills',
        'location',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'skills'            => MongoArray::class,
            'location'          => MongoArray::class,
        ];
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['super_admin', 'admin'], true);
    }

    public function canAccessAdminArea(string $area): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        $permissions = [
            'content_manager' => ['dashboard', 'content', 'careers', 'roadmaps', 'quizzes', 'media', 'reports'],
            'instructor' => ['dashboard', 'content', 'quizzes', 'reviews', 'reports'],
            'support_agent' => ['dashboard', 'users.read', 'users.support', 'reviews', 'certificates.read'],
        ];

        return in_array($area, $permissions[$this->role ?? ''] ?? [], true);
    }

    public function isActive(): bool
    {
        return ($this->status ?? 'active') === 'active';
    }
}
