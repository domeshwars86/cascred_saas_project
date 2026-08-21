<?php

namespace Tests\Feature;

use App\Domains\Audit\Actions\RecordAuditLogAction;
use App\Domains\Audit\Exceptions\AuditLogIsImmutableException;
use App\Domains\Audit\Models\AuditLog;
use App\Domains\Branch\Models\Branch;
use App\Domains\Company\Actions\SeedDefaultRolesForCompanyAction;
use App\Domains\Company\Models\Company;
use App\Domains\Customer\Models\Customer;
use App\Domains\Loan\Actions\DisburseLoanAction;
use App\Domains\Loan\Models\Loan;
use App\Domains\Shared\Services\CurrentCompany;
use App\Enums\LoanStatus;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermissionSeeder::class);
    }

    private function adminInCompany(Company $company): User
    {
        app(SeedDefaultRolesForCompanyAction::class)->handle($company);
        $user = User::factory()->create(['company_id' => $company->id]);

        app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);
        $user->assignRole('Admin');

        return $user;
    }

    private function loanFor(Company $company, array $overrides = []): Loan
    {
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);

        return Loan::factory()->for($company)->create(array_merge([
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
        ], $overrides));
    }

    public function test_record_audit_log_action_captures_all_fields(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $user = User::factory()->create(['company_id' => $company->id]);
        $loan = $this->loanFor($company);

        $log = app(RecordAuditLogAction::class)->handle(
            companyId: $company->id,
            user: $user,
            action: 'loan.approve',
            auditable: $loan,
            oldValues: ['status' => 'pending'],
            newValues: ['status' => 'approved'],
            ipAddress: '203.0.113.5',
            userAgent: 'Mozilla/5.0',
        );

        $this->assertSame('loan.approve', $log->action);
        $this->assertSame(['status' => 'pending'], $log->old_values);
        $this->assertSame(['status' => 'approved'], $log->new_values);
        $this->assertSame('203.0.113.5', $log->ip_address);
        $this->assertTrue($log->user->is($user));
        $this->assertTrue($log->auditable->is($loan));
    }

    public function test_an_audit_log_cannot_be_modified_after_creation(): void
    {
        $log = AuditLog::factory()->create();

        $log->action = 'tampered';

        $this->expectException(AuditLogIsImmutableException::class);

        $log->save();
    }

    public function test_an_audit_log_cannot_be_deleted(): void
    {
        $log = AuditLog::factory()->create();

        $this->expectException(AuditLogIsImmutableException::class);

        $log->delete();
    }

    public function test_audit_logs_are_scoped_to_the_current_company(): void
    {
        $companyA = Company::factory()->create();
        app(CurrentCompany::class)->set($companyA);
        AuditLog::factory()->create(['company_id' => $companyA->id]);

        $companyB = Company::factory()->create();
        app(CurrentCompany::class)->set($companyB);
        AuditLog::factory()->create(['company_id' => $companyB->id]);

        app(CurrentCompany::class)->set($companyA);
        $this->assertCount(1, AuditLog::all());
    }

    public function test_approving_a_loan_over_http_creates_an_audit_log_entry(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $loan = $this->loanFor($company);

        $this->actingAs($user)->post(route('loans.approve', $loan), [], [
            'HTTP_USER_AGENT' => 'PHPUnit-Test-Agent',
        ]);

        $log = AuditLog::where('action', 'loan.approve')->sole();
        $this->assertTrue($log->auditable->is($loan));
        $this->assertSame(['status' => LoanStatus::Pending->value], $log->old_values);
        $this->assertSame(['status' => LoanStatus::Approved->value], $log->new_values);
        $this->assertTrue($log->user->is($user));
    }

    public function test_disbursing_a_loan_over_http_creates_an_audit_log_entry(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $loan = $this->loanFor($company, ['status' => LoanStatus::Approved]);

        $this->actingAs($user)->post(route('loans.disburse', $loan));

        $log = AuditLog::where('action', 'loan.disburse')->sole();
        $this->assertSame(LoanStatus::Disbursed->value, $log->new_values['status']);
    }

    public function test_recording_a_payment_over_http_creates_an_audit_log_entry(): void
    {
        $company = Company::factory()->create();
        $user = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $loan = $this->loanFor($company, [
            'status' => LoanStatus::Approved,
            'principal_amount' => '1000.00',
            'interest_rate' => '0.00',
            'tenure_months' => 2,
        ]);
        app(DisburseLoanAction::class)->handle($loan, CarbonImmutable::now());

        $this->actingAs($user)->post(route('loans.payments.store', $loan), [
            'amount' => '500.00',
            'method' => 'cash',
            'paid_at' => now()->format('Y-m-d'),
        ]);

        $log = AuditLog::where('action', 'payment.create')->sole();
        $this->assertSame('500.00', $log->new_values['amount']);
    }
}
