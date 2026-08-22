<?php

namespace App\Domains\Shared\Services;

use App\Domains\Company\Models\Company;

/**
 * Holds the Company that the current unit of work (HTTP request, queued job,
 * or console command) is operating within.
 *
 * For web requests this is populated by EnsureCompanyContext middleware from
 * the authenticated user. Jobs and console commands that need company-scoped
 * data outside of a request must resolve the Company themselves and call
 * set() before touching any model that uses the BelongsToCompany trait.
 *
 * Bound as a singleton - one instance per request/process.
 */
class CurrentCompany
{
    protected ?Company $company = null;

    public function set(?Company $company): void
    {
        $this->company = $company;
    }

    public function get(): ?Company
    {
        return $this->company;
    }

    public function id(): ?int
    {
        return $this->company?->id;
    }

    public function has(): bool
    {
        return $this->company !== null;
    }

    public function clear(): void
    {
        $this->company = null;
    }
}
