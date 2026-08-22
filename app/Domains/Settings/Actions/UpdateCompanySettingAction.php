<?php

namespace App\Domains\Settings\Actions;

use App\Domains\Settings\DTO\UpdateCompanySettingDTO;
use App\Domains\Settings\Models\CompanySetting;

/**
 * updateOrCreate rather than a separate create/update split - from the
 * Admin's point of view there is only ever one settings form, whether or
 * not a row already exists yet.
 */
class UpdateCompanySettingAction
{
    public function handle(int $companyId, UpdateCompanySettingDTO $dto): CompanySetting
    {
        return CompanySetting::updateOrCreate(
            ['company_id' => $companyId],
            [
                'default_interest_rate' => $dto->defaultInterestRate,
                'default_tenure_months' => $dto->defaultTenureMonths,
                'min_loan_amount' => $dto->minLoanAmount,
                'max_loan_amount' => $dto->maxLoanAmount,
                'grace_period_days' => $dto->gracePeriodDays,
                'penalty_rate_percentage' => $dto->penaltyRatePercentage,
            ],
        );
    }
}
