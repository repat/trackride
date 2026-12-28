<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * Applies CompanyScope and stamps company_id on creation from TenantContext.
 * The company() relationship itself is defined per-model in
 * App\Models\Traits\Relationships\*Relationships.
 *
 * @mixin Model
 */
trait BelongsToCompany
{
    protected static function bootBelongsToCompany(): void
    {
        static::addGlobalScope(new CompanyScope);

        static::creating(function (Model $model): void {
            if (empty($model->company_id)) {
                $companyId = app(TenantContext::class)->companyId();
                if ($companyId !== null) {
                    $model->company_id = $companyId;
                }
            }
        });
    }
}
