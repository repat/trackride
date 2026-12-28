<?php

namespace App\Models;

use App\Models\Traits\Methods\DriverMethods;
use App\Models\Traits\Relationships\DriverRelationships;
use App\Support\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Driver extends Model
{
    use BelongsToCompany, DriverMethods, DriverRelationships, HasFactory, SoftDeletes;

    protected $fillable = ['company_id', 'user_id', 'name', 'phone', 'email', 'status', 'notes'];
}
