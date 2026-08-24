<?php

namespace Tests\Feature\Api;

use App\Domains\Company\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * The last of CLAUDE.md #34's four named channels
 * (docs/architecture.md #5/#7). Unlike security/payment/loan (logged
 * from inside an Action, once per meaningful business event),
 * LogApiRequests is a middleware appended to the whole 'api' group in
 * bootstrap/app.php - every API request is worth a line, including ones
 * that never reach a controller (a 401, a 429), which a middleware
 * covers naturally and a per-controller call would not.
 */
class ApiRequestLoggingTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_authenticated_api_request_is_logged_with_the_actual_status_and_user(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        Sanctum::actingAs($user);

        Log::shouldReceive('channel')->with('api')->andReturnSelf();
        Log::shouldReceive('info')->once()->with('API request', [
            'method' => 'GET',
            'path' => 'api/v1/loans',
            'status' => 200,
            'user_id' => $user->id,
            'ip' => '127.0.0.1',
        ]);

        $this->getJson('/api/v1/loans');
    }

    public function test_an_unauthenticated_api_request_is_still_logged_with_its_real_status(): void
    {
        // Never reaches a controller at all (auth:sanctum rejects it
        // first) - exactly the case a middleware covers that a
        // per-controller log call would miss entirely.
        Log::shouldReceive('channel')->with('api')->andReturnSelf();
        Log::shouldReceive('info')->once()->with('API request', [
            'method' => 'GET',
            'path' => 'api/v1/loans',
            'status' => 401,
            'user_id' => null,
            'ip' => '127.0.0.1',
        ]);

        $this->getJson('/api/v1/loans');
    }
}
