<?php

namespace Tests\Feature;

use App\Domains\Company\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserCompanyTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_may_belong_to_a_company(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);

        $this->assertTrue($user->company->is($company));
    }

    public function test_a_user_may_have_no_company(): void
    {
        $user = User::factory()->create();

        $this->assertNull($user->company_id);
        $this->assertNull($user->company);
    }

    public function test_company_id_cannot_be_mass_assigned(): void
    {
        $company = Company::factory()->create();
        $user = new User;

        $user->fill([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'company_id' => $company->id,
        ]);

        $this->assertNull($user->company_id);
    }
}
