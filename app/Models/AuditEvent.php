<?php

namespace App\Models;

use App\Models\Traits\Methods\AuditEventMethods;
use App\Models\Traits\Relationships\AuditEventRelationships;
use App\Support\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditEvent extends Model
{
    use AuditEventMethods, AuditEventRelationships, BelongsToCompany, HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'company_id', 'actor_type', 'actor_id', 'action', 'subject_type',
        'subject_id', 'ip_address', 'user_agent', 'metadata', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
