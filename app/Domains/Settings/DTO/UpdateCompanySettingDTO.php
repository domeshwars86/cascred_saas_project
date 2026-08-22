<?php

namespace App\Domains\Settings\DTO;

final readonly class UpdateCompanySettingDTO
{
    public function __construct(
        public ?string $defaultInterestRate,
        public ?int $defaultTenureMonths,
        public ?string $minLoanAmount,
        public ?string $maxLoanAmount,
        public int $gracePeriodDays,
        public ?string $penaltyRatePercentage,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            defaultInterestRate: isset($data['default_interest_rate']) ? (string) $data['default_interest_rate'] : null,
            defaultTenureMonths: isset($data['default_tenure_months']) ? (int) $data['default_tenure_months'] : null,
            minLoanAmount: isset($data['min_loan_amount']) ? (string) $data['min_loan_amount'] : null,
            maxLoanAmount: isset($data['max_loan_amount']) ? (string) $data['max_loan_amount'] : null,
            // Unlike the fields above, "unset" doesn't mean "no bound" here -
            // grace_period_days always has a real value (the documented
            // 3-day default per docs/domains/loan-emi-calculation.md #8),
            // so a missing/blank submission falls back to that default
            // rather than becoming 0 (which would mean something different:
            // no grace period at all).
            gracePeriodDays: isset($data['grace_period_days']) ? (int) $data['grace_period_days'] : 3,
            penaltyRatePercentage: isset($data['penalty_rate_percentage']) ? (string) $data['penalty_rate_percentage'] : null,
        );
    }
}
