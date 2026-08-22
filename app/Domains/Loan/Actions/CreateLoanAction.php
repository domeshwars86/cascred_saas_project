<?php

namespace App\Domains\Loan\Actions;

use App\Domains\Loan\DTO\StoreLoanDTO;
use App\Domains\Loan\Models\Loan;
use App\Enums\InterestMethod;
use App\Enums\LoanStatus;
use Illuminate\Support\Str;

class CreateLoanAction
{
    public function handle(int $companyId, StoreLoanDTO $dto): Loan
    {
        return Loan::create([
            'company_id' => $companyId,
            'branch_id' => $dto->branchId,
            'customer_id' => $dto->customerId,
            'loan_number' => $this->generateLoanNumber(),
            'principal_amount' => $dto->principalAmount,
            'interest_rate' => $dto->interestRate,
            'interest_method' => InterestMethod::ReducingBalance,
            'tenure_months' => $dto->tenureMonths,
            'status' => LoanStatus::Pending,
        ]);
    }

    /**
     * Random rather than sequential: a sequential counter shared across
     * concurrent loan applications would need its own locking to avoid
     * collisions, which this avoids entirely at negligible collision risk.
     */
    private function generateLoanNumber(): string
    {
        return 'LN-'.strtoupper(Str::random(10));
    }
}
