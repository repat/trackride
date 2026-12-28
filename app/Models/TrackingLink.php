<?php

namespace App\Models;

use App\Models\Traits\Methods\TrackingLinkMethods;
use App\Models\Traits\Relationships\TrackingLinkRelationships;
use App\Support\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrackingLink extends Model
{
    use BelongsToCompany, HasFactory, TrackingLinkMethods, TrackingLinkRelationships;

    protected $hidden = ['token_hash'];

    protected $fillable = [
        'company_id', 'stop_id', 'token_hash', 'expires_at', 'revoked_at',
        'last_accessed_at', 'access_count',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'last_accessed_at' => 'datetime',
            'access_count' => 'integer',
        ];
    }
}
