<?php

namespace Tests\Feature;

use App\Domains\Branch\Models\Branch;
use App\Domains\Company\Actions\SeedDefaultRolesForCompanyAction;
use App\Domains\Company\Models\Company;
use App\Domains\Customer\Models\Customer;
use App\Domains\EMI\Actions\MarkOverdueInstallmentsAction;
use App\Domains\EMI\Models\EmiInstallment;
use App\Domains\EMI\Notifications\EmiInstallmentOverdueNotification;
use App\Domains\Loan\Actions\DisburseLoanAction;
use App\Domains\Loan\Models\Loan;
use App\Domains\Loan\Notifications\LoanApprovedNotification;
use App\Domains\Loan\Notifications\LoanDisbursedNotification;
use App\Domains\Loan\Notifications\LoanRejectedNotification;
use App\Domains\Payment\Notifications\PaymentReceivedNotification;
use App\Domains\Shared\Services\CurrentCompany;
use App\Enums\InstallmentStatus;
use App\Enums\LoanStatus;
use App\Enums\Permission;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class NotificationTest extends TestCase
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

    public function test_approving_a_loan_notifies_company_admins(): void
    {
        Notification::fake();

        $company = Company::factory()->create();
        $admin = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $loan = $this->loanFor($company);

        $this->actingAs($admin)->post(route('loans.approve', $loan));

        Notification::assertSentTo($admin, LoanApprovedNotification::class);
    }

    public function test_rejecting_a_loan_notifies_company_admins(): void
    {
        Notification::fake();

        $company = Company::factory()->create();
        $admin = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $loan = $this->loanFor($company);

        $this->actingAs($admin)->post(route('loans.reject', $loan));

        Notification::assertSentTo($admin, LoanRejectedNotification::class);
    }

    public function test_disbursing_a_loan_notifies_company_admins(): void
    {
        Notification::fake();

        $company = Company::factory()->create();
        $admin = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $loan = $this->loanFor($company, ['status' => LoanStatus::Approved]);

        $this->actingAs($admin)->post(route('loans.disburse', $loan));

        Notification::assertSentTo($admin, LoanDisbursedNotification::class);
    }

    public function test_recording_a_payment_notifies_company_admins(): void
    {
        Notification::fake();

        $company = Company::factory()->create();
        $admin = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $loan = $this->loanFor($company, [
            'status' => LoanStatus::Approved,
            'principal_amount' => '1000.00',
            'interest_rate' => '0.00',
            'tenure_months' => 2,
        ]);
        app(DisburseLoanAction::class)->handle($loan, CarbonImmutable::now());

        $this->actingAs($admin)->post(route('loans.payments.store', $loan), [
            'amount' => '500.00',
            'method' => 'cash',
            'paid_at' => now()->format('Y-m-d'),
        ]);

        Notification::assertSentTo($admin, PaymentReceivedNotification::class);
    }

    public function test_notifications_do_not_leak_to_admins_of_another_company(): void
    {
        Notification::fake();

        $company = Company::factory()->create();
        $approver = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $loan = $this->loanFor($company);

        $otherCompany = Company::factory()->create();
        $otherAdmin = $this->adminInCompany($otherCompany);

        $this->actingAs($approver)->post(route('loans.approve', $loan));

        Notification::assertNotSentTo($otherAdmin, LoanApprovedNotification::class);
    }

    public function test_approving_a_loan_still_succeeds_when_the_company_has_no_admin_role_yet(): void
    {
        // No SeedDefaultRolesForCompanyAction call here - the company has
        // no roles at all, only a direct permission grant (bypassing
        // roles entirely) so the approval itself is authorized without an
        // "Admin" role existing anywhere. Approving the loan must not
        // fail just because there's nobody to notify; a notification-
        // layer problem should never be able to break the core business
        // action.
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);
        $user->givePermissionTo(Permission::LoanApprove->value);

        app(CurrentCompany::class)->set($company);
        $loan = $this->loanFor($company);

        $response = $this->actingAs($user)->post(route('loans.approve', $loan));

        $response->assertRedirect();
        $this->assertSame(LoanStatus::Approved, $loan->fresh()->status);
    }

    public function test_the_notification_is_actually_stored_in_the_database_without_faking(): void
    {
        $company = Company::factory()->create();
        $admin = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $loan = $this->loanFor($company);

        $this->actingAs($admin)->post(route('loans.approve', $loan));

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $admin->id,
            'type' => LoanApprovedNotification::class,
        ]);
    }

    private function installment(Company $company, string $dueDate, array $overrides = []): EmiInstallment
    {
        app(CurrentCompany::class)->set($company);

        return EmiInstallment::factory()->for($company)->create(array_merge([
            'due_date' => $dueDate,
            'emi_amount' => '1000.00',
            'principal_component' => '900.00',
            'interest_component' => '100.00',
            'status' => InstallmentStatus::Pending,
        ], $overrides));
    }

    public function test_an_installment_going_overdue_notifies_company_admins(): void
    {
        Notification::fake();

        $company = Company::factory()->create();
        $admin = $this->adminInCompany($company);
        $installment = $this->installment($company, Carbon::today()->subDays(10)->toDateString());

        app(MarkOverdueInstallmentsAction::class)->handle();

        Notification::assertSentTo($admin, EmiInstallmentOverdueNotification::class, function ($notification) use ($installment) {
            return $notification->installment->is($installment);
        });
    }

    public function test_an_installment_that_is_not_yet_overdue_does_not_notify_anyone(): void
    {
        Notification::fake();

        $company = Company::factory()->create();
        $this->adminInCompany($company);
        $this->installment($company, Carbon::today()->addMonth()->toDateString());

        app(MarkOverdueInstallmentsAction::class)->handle();

        Notification::assertNothingSent();
    }

    public function test_running_the_overdue_sweep_twice_does_not_notify_twice(): void
    {
        Notification::fake();

        $company = Company::factory()->create();
        $admin = $this->adminInCompany($company);
        $this->installment($company, Carbon::today()->subDays(10)->toDateString());

        app(MarkOverdueInstallmentsAction::class)->handle();
        app(MarkOverdueInstallmentsAction::class)->handle();

        Notification::assertSentToTimes($admin, EmiInstallmentOverdueNotification::class, 1);
    }

    public function test_marking_installments_overdue_still_succeeds_when_the_company_has_no_admin_role_yet(): void
    {
        // Same reasoning as the loan-approval equivalent above - a
        // notification-layer problem must never be able to break the
        // core sweep/penalty logic.
        $company = Company::factory()->create();
        $this->installment($company, Carbon::today()->subDays(10)->toDateString());

        $markedCount = app(MarkOverdueInstallmentsAction::class)->handle();

        $this->assertSame(1, $markedCount);
    }
}
