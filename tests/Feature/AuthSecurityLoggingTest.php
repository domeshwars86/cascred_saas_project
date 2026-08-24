<?php

namespace Tests\Feature;

use App\Domains\Branch\Models\Branch;
use App\Domains\Company\Models\Company;
use App\Domains\Customer\Models\Customer;
use App\Domains\Customer\Models\CustomerAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/**
 * CLAUDE.md #34: "Important operations must be observable... Potential
 * channels: application, security, audit, payment, loan, api." 'audit'
 * is deliberately not one of the new channels (config/logging.php's own
 * comment explains why - App\Domains\Audit\Models\AuditLog already is
 * one, in the database, not a text-log duplicate). These tests cover the
 * one wired-up channel so far: 'security', for both login flows
 * (LoginRequest and PortalLoginRequest) - never the password itself,
 * only email/IP.
 */
class AuthSecurityLoggingTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_failed_staff_login_is_logged_to_the_security_channel_without_the_password(): void
    {
        $user = User::factory()->create(['password' => Hash::make('correct-password')]);

        Log::shouldReceive('channel')->with('security')->andReturnSelf();
        Log::shouldReceive('warning')
            ->once()
            ->with('Staff login failed', \Mockery::on(function (array $context) {
                return ! str_contains(json_encode($context), 'wrong-password');
            }));

        $this->post(route('login'), ['email' => $user->email, 'password' => 'wrong-password']);
    }

    public function test_a_successful_staff_login_is_logged_to_the_security_channel(): void
    {
        $user = User::factory()->create(['password' => Hash::make('correct-password')]);

        Log::shouldReceive('channel')->with('security')->andReturnSelf();
        Log::shouldReceive('info')->once()->with('Staff login succeeded', ['email' => $user->email, 'ip' => '127.0.0.1']);

        $this->post(route('login'), ['email' => $user->email, 'password' => 'correct-password']);
    }

    public function test_a_failed_portal_login_is_logged_to_the_security_channel_without_the_password(): void
    {
        $company = Company::factory()->create();
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);
        $account = CustomerAccount::factory()->create([
            'customer_id' => $customer->id,
            'company_id' => $company->id,
            'password' => Hash::make('correct-password'),
        ]);

        Log::shouldReceive('channel')->with('security')->andReturnSelf();
        Log::shouldReceive('warning')
            ->once()
            ->with('Portal login failed', \Mockery::on(function (array $context) {
                return ! str_contains(json_encode($context), 'wrong-password');
            }));

        $this->post(route('portal.login'), ['email' => $account->email, 'password' => 'wrong-password']);
    }

    public function test_a_successful_portal_login_is_logged_to_the_security_channel(): void
    {
        $company = Company::factory()->create();
        $branch = Branch::factory()->for($company)->create();
        $customer = Customer::factory()->for($company)->create(['branch_id' => $branch->id]);
        $account = CustomerAccount::factory()->create([
            'customer_id' => $customer->id,
            'company_id' => $company->id,
            'password' => Hash::make('correct-password'),
        ]);

        Log::shouldReceive('channel')->with('security')->andReturnSelf();
        Log::shouldReceive('info')->once()->with('Portal login succeeded', ['email' => $account->email, 'ip' => '127.0.0.1']);

        $this->post(route('portal.login'), ['email' => $account->email, 'password' => 'correct-password']);
    }
}
