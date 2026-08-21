<?php

namespace Tests\Feature;

use App\Domains\Company\Models\Company;
use App\Domains\EMI\Actions\GenerateEMIScheduleAction;
use App\Domains\EMI\Models\EmiInstallment;
use App\Domains\Loan\Models\Loan;
use App\Domains\Shared\Services\CurrentCompany;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenerateEMIScheduleActionTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_persists_the_full_schedule_against_the_loan(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);

        $loan = Loan::factory()->for($company)->create([
            'principal_amount' => '100000.00',
            'interest_rate' => '12.00',
            'tenure_months' => 12,
        ]);

        app(GenerateEMIScheduleAction::class)->handle($loan, CarbonImmutable::parse('2026-01-15'));

        $this->assertCount(12, $loan->installments);
        $this->assertDatabaseCount('emi_installments', 12);
    }

    public function test_generated_installments_belong_to_the_loans_company(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);

        $loan = Loan::factory()->for($company)->create(['tenure_months' => 3]);

        app(GenerateEMIScheduleAction::class)->handle($loan, CarbonImmutable::now());

        foreach ($loan->installments as $installment) {
            $this->assertSame($company->id, $installment->company_id);
        }
    }

    public function test_installments_are_scoped_to_the_current_company(): void
    {
        $companyA = Company::factory()->create();
        $companyB = Company::factory()->create();

        app(CurrentCompany::class)->set($companyA);
        $loanA = Loan::factory()->for($companyA)->create(['tenure_months' => 2]);
        app(GenerateEMIScheduleAction::class)->handle($loanA, CarbonImmutable::now());

        app(CurrentCompany::class)->set($companyB);
        $loanB = Loan::factory()->for($companyB)->create(['tenure_months' => 2]);
        app(GenerateEMIScheduleAction::class)->handle($loanB, CarbonImmutable::now());

        app(CurrentCompany::class)->set($companyA);
        $visible = EmiInstallment::all();

        $this->assertCount(2, $visible);
    }
}
