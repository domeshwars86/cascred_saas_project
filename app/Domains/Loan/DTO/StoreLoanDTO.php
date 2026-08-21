<?php

namespace App\Domains\Loan\DTO;

final readonly class StoreLoanDTO
{
    public function __construct(
        public int $branchId,
        public int $customerId,
        public string $principalAmount,
        public string $interestRate,
        public int $tenureMonths,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            branchId: (int) $data['branch_id'],
            customerId: (int) $data['customer_id'],
            principalAmount: (string) $data['principal_amount'],
            interestRate: (string) $data['interest_rate'],
            tenureMonths: (int) $data['tenure_months'],
        );
    }
}
