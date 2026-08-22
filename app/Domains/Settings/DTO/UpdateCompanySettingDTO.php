<?php

namespace App\Domains\Settings\DTO;

final readonly class UpdateCompanySettingDTO
{
    public function __construct(
        public ?string $defaultInterestRate,
        public ?int $defaultTenureMonths,
        public ?string $minLoanAmount,
        public ?string $maxLoanAmount,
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
        );
    }
}
