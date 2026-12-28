<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Models\Traits\Methods\UserMethods;
use App\Models\Traits\Relationships\UserRelationships;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes, UserMethods, UserRelationships;

    protected $hidden = ['password', 'remember_token'];

    protected $fillable = [
        'company_id', 'name', 'email', 'password', 'role', 'status', 'locale', 'last_login_at',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }
}
