<?php

namespace Tests\Feature;

use App\Domains\Company\Actions\SeedDefaultRolesForCompanyAction;
use App\Domains\Company\Models\Company;
use App\Domains\Employee\Models\Employee;
use App\Domains\Shared\Services\CurrentCompany;
use App\Enums\EmployeeStatus;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class EmployeeWorkflowTest extends TestCase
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

    public function test_adding_an_employee_creates_a_user_account_and_an_employee_record(): void
    {
        Notification::fake();

        $company = Company::factory()->create();
        $admin = $this->adminInCompany($company);

        $response = $this->actingAs($admin)->post(route('employees.store'), [
            'name' => 'Priya Sharma',
            'email' => 'priya@example.com',
            'designation' => 'Loan Officer',
        ]);

        $response->assertRedirect(route('employees.index'));

        $newUser = User::where('email', 'priya@example.com')->first();
        $this->assertNotNull($newUser);
        $this->assertSame($company->id, $newUser->company_id);

        $this->assertDatabaseHas('employees', [
            'user_id' => $newUser->id,
            'company_id' => $company->id,
            'designation' => 'Loan Officer',
        ]);
    }

    public function test_adding_an_employee_sends_a_password_reset_notification(): void
    {
        Notification::fake();

        $company = Company::factory()->create();
        $admin = $this->adminInCompany($company);

        $this->actingAs($admin)->post(route('employees.store'), [
            'name' => 'Priya Sharma',
            'email' => 'priya@example.com',
            'designation' => 'Loan Officer',
        ]);

        $newUser = User::where('email', 'priya@example.com')->first();
        Notification::assertSentTo($newUser, ResetPassword::class);
    }

    public function test_adding_an_employee_with_a_role_assigns_it(): void
    {
        Notification::fake();

        $company = Company::factory()->create();
        $admin = $this->adminInCompany($company);
        app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);
        $branchManagerRole = Role::where('company_id', $company->id)
            ->where('name', 'Branch Manager')->first();

        $this->actingAs($admin)->post(route('employees.store'), [
            'name' => 'Priya Sharma',
            'email' => 'priya@example.com',
            'designation' => 'Branch Manager',
            'role_id' => $branchManagerRole->id,
        ]);

        $newUser = User::where('email', 'priya@example.com')->first();
        app(PermissionRegistrar::class)->setPermissionsTeamId($company->id);
        $this->assertTrue($newUser->hasRole('Branch Manager'));
    }

    public function test_an_employee_may_be_added_without_a_role(): void
    {
        Notification::fake();

        $company = Company::factory()->create();
        $admin = $this->adminInCompany($company);

        $response = $this->actingAs($admin)->post(route('employees.store'), [
            'name' => 'Field Agent',
            'email' => 'agent@example.com',
            'designation' => 'Field Agent',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('users', ['email' => 'agent@example.com']);
    }

    public function test_email_must_be_unique_across_all_users(): void
    {
        Notification::fake();

        $company = Company::factory()->create();
        $admin = $this->adminInCompany($company);
        User::factory()->create(['email' => 'taken@example.com']);

        $response = $this->actingAs($admin)->post(route('employees.store'), [
            'name' => 'Someone',
            'email' => 'taken@example.com',
            'designation' => 'Loan Officer',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_a_user_without_permission_cannot_add_an_employee(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]); // no role

        $response = $this->actingAs($user)->post(route('employees.store'), [
            'name' => 'Someone',
            'email' => 'someone@example.com',
            'designation' => 'Loan Officer',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'someone@example.com']);
    }

    public function test_a_user_with_permission_can_update_an_employee(): void
    {
        $company = Company::factory()->create();
        $admin = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $employee = Employee::factory()->for($company)->create(['designation' => 'Old Title']);

        $response = $this->actingAs($admin)->put(route('employees.update', $employee), [
            'designation' => 'New Title',
            'status' => EmployeeStatus::Suspended->value,
        ]);

        $response->assertRedirect(route('employees.index'));
        $employee->refresh();
        $this->assertSame('New Title', $employee->designation);
        $this->assertSame(EmployeeStatus::Suspended, $employee->status);
    }

    public function test_a_user_from_another_company_cannot_update_this_employee(): void
    {
        $company = Company::factory()->create();
        app(CurrentCompany::class)->set($company);
        $employee = Employee::factory()->for($company)->create();

        $otherCompany = Company::factory()->create();
        $userFromOtherCompany = $this->adminInCompany($otherCompany);

        $response = $this->actingAs($userFromOtherCompany)->put(route('employees.update', $employee), [
            'designation' => 'Hijacked',
            'status' => EmployeeStatus::Active->value,
        ]);

        $response->assertNotFound();
    }

    public function test_index_create_and_edit_views_render_successfully(): void
    {
        $company = Company::factory()->create();
        $admin = $this->adminInCompany($company);
        app(CurrentCompany::class)->set($company);
        $employee = Employee::factory()->for($company)->create();

        $this->actingAs($admin)->get(route('employees.index'))->assertOk();
        $this->actingAs($admin)->get(route('employees.create'))->assertOk();
        $this->actingAs($admin)->get(route('employees.edit', $employee))->assertOk();
    }
}
