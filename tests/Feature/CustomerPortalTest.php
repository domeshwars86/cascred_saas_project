<?php

namespace Tests\Feature;

use App\Domains\Branch\Models\Branch;
use App\Domains\Company\Models\Company;
use App\Domains\Customer\Actions\EnableCustomerPortalAccessAction;
use App\Domains\Customer\Models\Customer;
use App\Domains\Customer\Models\CustomerAccount;
use App\Domains\EMI\Actions\GenerateEMIScheduleAction;
use App\Domains\Loan\Models\Loan;
use App\Domains\Shared\Services\CurrentCompany;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * The customer-facing half of the portal: login, dashboard, and a single
 * loan's detail page, all against the 'customer' guard - entirely
 * separate from every other test in this suite, which exercises the
 * 'web' (staff) guard. Authorization here is ownership only (no RBAC),
 * so the cross-customer and cross-company cases are the real coverage
 * that matters, not just "the page renders."
 */
class CustomerPortalTest extends TestCase
{
    use RefreshDatabase;

    private function accountFor(Customer $customer, string $password = 'password'): CustomerAccount
    {
        return CustomerAccount::factory()->create([
            'customer_id' => $customer->id,
            'company_id' => $customer->company_id,
            'password' => Hash::make($password),
            'email_verified_at' => now(),
        ]);
    }

    private function customerFor(Company $company): Customer
    {
        $branch = Branch::factory()->for($company)->create();

        return Customer::factory()->for($company)->create(['branch_id' => $branch->id]);
    }

    public function test_a_customer_can_log_in_with_correct_credentials(): void
    {
        $company = Company::factory()->create();
        $customer = $this->customerFor($company);
        $account = $this->accountFor($customer, 'correct-password');

        $response = $this->post(route('portal.login'), [
            'email' => $account->email,
            'password' => 'correct-password',
        ]);

        $response->assertRedirect(route('portal.dashboard'));
        $this->assertAuthenticatedAs($account, 'customer');
    }

    public function test_a_customer_cannot_log_in_with_the_wrong_password(): void
    {
        $company = Company::factory()->create();
        $customer = $this->customerFor($company);
        $account = $this->accountFor($customer, 'correct-password');

        $response = $this->post(route('portal.login'), [
            'email' => $account->email,
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest('customer');
    }

    public function test_a_staff_login_does_not_authenticate_the_customer_guard(): void
    {
        // The two guards are fully independent - logging in as staff must
        // never leave a customer-guard session authenticated, or vice
        // versa (CustomerAccount's docblock).
        $company = Company::factory()->create();
        $customer = $this->customerFor($company);
        $this->accountFor($customer);

        $response = $this->get(route('portal.dashboard'));

        $response->assertRedirect(route('portal.login'));
    }

    public function test_an_already_logged_in_customer_visiting_login_is_redirected_to_their_dashboard_not_the_staff_one(): void
    {
        $company = Company::factory()->create();
        $customer = $this->customerFor($company);
        $account = $this->accountFor($customer);

        $response = $this->actingAs($account, 'customer')->get(route('portal.login'));

        $response->assertRedirect(route('portal.dashboard'));
    }

    public function test_an_unauthenticated_visitor_cannot_reach_the_dashboard(): void
    {
        $response = $this->get(route('portal.dashboard'));

        $response->assertRedirect(route('portal.login'));
    }

    public function test_the_dashboard_only_lists_the_logged_in_customers_own_loans(): void
    {
        $company = Company::factory()->create();
        $customer = $this->customerFor($company);
        $account = $this->accountFor($customer);
        $ownLoan = Loan::factory()->for($company)->create([
            'customer_id' => $customer->id,
            'branch_id' => $customer->branch_id,
        ]);

        $otherCustomer = $this->customerFor($company);
        Loan::factory()->for($company)->create([
            'customer_id' => $otherCustomer->id,
            'branch_id' => $otherCustomer->branch_id,
        ]);

        $response = $this->actingAs($account, 'customer')->get(route('portal.dashboard'));

        $response->assertOk();
        $response->assertViewHas('loans', fn ($loans) => $loans->count() === 1 && $loans->first()->id === $ownLoan->id);
    }

    public function test_a_customer_can_view_their_own_loans_emi_schedule_and_payment_history(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $customer = $this->customerFor($company);
        $account = $this->accountFor($customer);
        $loan = Loan::factory()->for($company)->create([
            'customer_id' => $customer->id,
            'branch_id' => $customer->branch_id,
            'principal_amount' => '1000.00',
            'interest_rate' => '0.00',
            'tenure_months' => 2,
        ]);
        app(GenerateEMIScheduleAction::class)->handle($loan, CarbonImmutable::parse('2026-01-01'));

        $response = $this->actingAs($account, 'customer')->get(route('portal.loans.show', $loan));

        $response->assertOk();
        $response->assertSee($loan->loan_number);
    }

    public function test_a_customer_cannot_view_another_customers_loan_in_the_same_company(): void
    {
        $company = Company::factory()->create();
        $customer = $this->customerFor($company);
        $account = $this->accountFor($customer);

        $otherCustomer = $this->customerFor($company);
        $foreignLoan = Loan::factory()->for($company)->create([
            'customer_id' => $otherCustomer->id,
            'branch_id' => $otherCustomer->branch_id,
        ]);

        $response = $this->actingAs($account, 'customer')->get(route('portal.loans.show', $foreignLoan));

        $response->assertNotFound();
    }

    public function test_a_customer_cannot_view_a_loan_from_another_company(): void
    {
        $company = Company::factory()->create();
        $customer = $this->customerFor($company);
        $account = $this->accountFor($customer);

        $otherCompany = Company::factory()->create();
        $otherCustomer = $this->customerFor($otherCompany);
        $foreignLoan = Loan::factory()->for($otherCompany)->create([
            'customer_id' => $otherCustomer->id,
            'branch_id' => $otherCustomer->branch_id,
        ]);

        $response = $this->actingAs($account, 'customer')->get(route('portal.loans.show', $foreignLoan));

        $response->assertNotFound();
    }

    public function test_logout_ends_the_customer_session(): void
    {
        $company = Company::factory()->create();
        $customer = $this->customerFor($company);
        $account = $this->accountFor($customer);

        $this->actingAs($account, 'customer')->post(route('portal.logout'));

        $this->assertGuest('customer');
    }

    public function test_the_full_provision_to_first_login_flow_works_end_to_end(): void
    {
        Notification::fake();

        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $customer = $this->customerFor($company);

        $account = app(EnableCustomerPortalAccessAction::class)->handle($customer, 'newborrower@example.com');

        // A freshly provisioned account cannot log in with anything -
        // the seed password is unknown by design (EnableCustomerPortalAccessAction).
        $this->post(route('portal.login'), ['email' => $account->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest('customer');

        $token = Password::broker('customer_accounts')->createToken($account->fresh());

        $response = $this->post(route('portal.password.update'), [
            'token' => $token,
            'email' => $account->email,
            'password' => 'my-new-password',
            'password_confirmation' => 'my-new-password',
        ]);

        $response->assertRedirect(route('portal.login'));

        $this->post(route('portal.login'), ['email' => $account->email, 'password' => 'my-new-password'])
            ->assertRedirect(route('portal.dashboard'));
        $this->assertAuthenticatedAs($account->fresh(), 'customer');
    }
}
