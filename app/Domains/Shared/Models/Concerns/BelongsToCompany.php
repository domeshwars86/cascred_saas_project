<?php

namespace App\Domains\Shared\Models\Concerns;

use App\Domains\Shared\Models\Scopes\CompanyScope;
use App\Domains\Shared\Services\CurrentCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Opt-in tenant isolation for models that belong to a single Company.
 *
 * Deliberately NOT applied automatically to every model (CLAUDE.md #16 warns
 * against global scopes that create "dangerous hidden behavior") - a model
 * must explicitly `use BelongsToCompany;`, so the isolation boundary is
 * visible in the class declaration, not implicit.
 *
 * - Auto-scopes all queries to the current company (see CompanyScope).
 * - Auto-fills company_id on create when not already set.
 * - Escape hatch for legitimate cross-company platform/admin queries:
 *       SomeModel::withoutCompanyScope()->get();
 *   Always a visible, greppable line in the diff - never a silent bypass.
 *
 * NOT used on App\Models\User: authentication must look up a user by email
 * before any company context exists, so scoping User by company would break
 * login. Listing a company's users is `$company->users`, no trait needed.
 */
trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope(new CompanyScope);

        static::creating(function (Model $model) {
            if (! $model->company_id) {
                $model->company_id = app(CurrentCompany::class)->id();
            }
        });
    }

    public static function withoutCompanyScope(): Builder
    {
        return static::withoutGlobalScope(CompanyScope::class);
    }
}
