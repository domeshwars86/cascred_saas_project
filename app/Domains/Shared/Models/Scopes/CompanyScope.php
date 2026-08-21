<?php

namespace App\Domains\Shared\Models\Scopes;

use App\Domains\Shared\Services\CurrentCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Constrains a query to the current company, resolved from the bound
 * CurrentCompany singleton.
 *
 * Fails closed: if no company is currently resolved (e.g. a queued job or
 * console command forgot to set one), the query returns zero rows rather
 * than silently returning every company's data.
 */
class CompanyScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $companyId = app(CurrentCompany::class)->id();

        if ($companyId === null) {
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->where($model->getTable().'.company_id', $companyId);
    }
}
