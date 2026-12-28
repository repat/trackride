<?php

namespace App\Models;

use App\Models\Traits\Methods\CompanyMethods;
use App\Models\Traits\Relationships\CompanyRelationships;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Company extends Model
{
    use CompanyMethods, CompanyRelationships, HasFactory;

    protected $fillable = ['name', 'slug', 'status', 'timezone', 'locale'];
}
