<?php

namespace Tests\Feature;

use App\Domains\Company\Models\Company;
use App\Domains\Shared\Services\CurrentCompany;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnsureCompanyContextTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_with_a_company_reaches_the_dashboard_and_resolves_current_company(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $this->assertTrue(app(CurrentCompany::class)->get()->is($company));
    }

    public function test_a_user_with_no_company_is_redirected_to_the_pending_notice(): void
    {
        $user = User::factory()->create(['company_id' => null]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertRedirect(route('company.pending'));
    }

    public function test_the_pending_notice_route_does_not_itself_require_a_company(): void
    {
        $user = User::factory()->create(['company_id' => null]);

        $response = $this->actingAs($user)->get(route('company.pending'));

        $response->assertOk();
    }
}
