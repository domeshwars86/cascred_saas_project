<?php

namespace Tests\Feature;

use App\Domains\Branch\Models\Branch;
use App\Domains\Company\Actions\SeedDefaultRolesForCompanyAction;
use App\Domains\Company\Models\Company;
use App\Domains\Customer\Models\Customer;
use App\Domains\Loan\Models\Loan;
use App\Domains\Shared\Services\CurrentCompany;
use App\Enums\LoanStatus;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * report.view/report.export existed in the Permission enum since its
 * first commit but had no implementation until this Loan report - same
 * "permission row exists, nothing enforces it yet" gap customer.delete
 * was in before it got a real Policy.
 */
class ReportWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
    }

    private function userWithRole(Company $company, string $role): User
    {
        app(SeedDefaultRolesForCompanyAction::class)->handle($company);
        $user = User::factory()->create(['company_id' => $company->id]);

        app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);
        $user->assignRole($role);

        return $user;
    }

    private function loanFor(Company $company, Branch $branch, LoanStatus $status, string $createdAt): Loan
    {
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);

        return Loan::factory()->for($company)->create([
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'status' => $status,
            'created_at' => $createdAt,
        ]);
    }

    public function test_a_user_with_report_view_can_see_the_loan_report(): void
    {
        $company = Company::factory()->create();
        $user = $this->userWithRole($company, 'Admin');
        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create();
        $this->loanFor($company, $branch, LoanStatus::Approved, '2026-01-10');

        $response = $this->actingAs($user)->get(route('reports.loans'));

        $response->assertOk();
    }

    public function test_a_user_without_report_view_cannot_see_the_loan_report(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]); // no role at all
        app(CurrentCompany::class)->set($company);

        $response = $this->actingAs($user)->get(route('reports.loans'));

        $response->assertForbidden();
    }

    public function test_the_report_filters_by_status_branch_and_date_range(): void
    {
        $company = Company::factory()->create();
        $user = $this->userWithRole($company, 'Admin');
        app(CurrentCompany::class)->set($company);

        $branchA = Branch::factory()->for($company)->create();
        $branchB = Branch::factory()->for($company)->create();

        $matching = $this->loanFor($company, $branchA, LoanStatus::Approved, '2026-02-15');
        $wrongStatus = $this->loanFor($company, $branchA, LoanStatus::Pending, '2026-02-15');
        $wrongBranch = $this->loanFor($company, $branchB, LoanStatus::Approved, '2026-02-15');
        $wrongDate = $this->loanFor($company, $branchA, LoanStatus::Approved, '2026-05-01');

        $response = $this->actingAs($user)->get(route('reports.loans', [
            'status' => LoanStatus::Approved->value,
            'branch_id' => $branchA->id,
            'date_from' => '2026-02-01',
            'date_to' => '2026-02-28',
        ]));

        $response->assertOk();
        $response->assertViewHas('loans', function ($loans) use ($matching, $wrongStatus, $wrongBranch, $wrongDate) {
            $ids = $loans->pluck('id');

            return $ids->contains($matching->id)
                && ! $ids->contains($wrongStatus->id)
                && ! $ids->contains($wrongBranch->id)
                && ! $ids->contains($wrongDate->id);
        });
    }

    public function test_the_report_only_shows_loans_from_the_current_company(): void
    {
        $company = Company::factory()->create();
        $user = $this->userWithRole($company, 'Admin');
        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create();
        $ownLoan = $this->loanFor($company, $branch, LoanStatus::Approved, '2026-02-15');

        $otherCompany = Company::factory()->create();
        $otherBranch = Branch::factory()->for($otherCompany)->create();
        $foreignLoan = $this->loanFor($otherCompany, $otherBranch, LoanStatus::Approved, '2026-02-15');

        $response = $this->actingAs($user)->get(route('reports.loans'));

        $response->assertViewHas('loans', function ($loans) use ($ownLoan, $foreignLoan) {
            $ids = $loans->pluck('id');

            return $ids->contains($ownLoan->id) && ! $ids->contains($foreignLoan->id);
        });
    }

    public function test_a_user_with_report_export_can_download_the_csv(): void
    {
        $company = Company::factory()->create();
        $user = $this->userWithRole($company, 'Admin');
        app(CurrentCompany::class)->set($company);
        $branch = Branch::factory()->for($company)->create();
        $loan = $this->loanFor($company, $branch, LoanStatus::Approved, '2026-02-15');

        $response = $this->actingAs($user)->get(route('reports.loans.export'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();
        $this->assertStringContainsString($loan->loan_number, $content);
        $this->assertStringContainsString('Loan Number', $content);
    }

    public function test_a_user_with_view_but_not_export_permission_cannot_download_the_csv(): void
    {
        $company = Company::factory()->create();
        $user = $this->userWithRole($company, 'Branch Manager'); // has report.view, not report.export
        app(CurrentCompany::class)->set($company);

        $response = $this->actingAs($user)->get(route('reports.loans.export'));

        $response->assertForbidden();
    }
}
