<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_credentials_issue_a_token(): void
    {
        $user = User::factory()->create(['password' => bcrypt('correct-password')]);

        $response = $this->postJson('/api/v1/auth/tokens', [
            'email' => $user->email,
            'password' => 'correct-password',
            'device_name' => 'test-suite',
        ]);

        $response->assertOk();
        $response->assertJsonStructure(['token']);
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_id' => $user->id,
            'name' => 'test-suite',
        ]);
    }

    public function test_an_incorrect_password_is_rejected(): void
    {
        $user = User::factory()->create(['password' => bcrypt('correct-password')]);

        $response = $this->postJson('/api/v1/auth/tokens', [
            'email' => $user->email,
            'password' => 'wrong-password',
            'device_name' => 'test-suite',
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('email');
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_an_unregistered_email_gets_the_same_generic_error_as_a_wrong_password(): void
    {
        // Same assertion shape as the wrong-password case above - the
        // response must not let a caller distinguish "no such account"
        // from "wrong password" (see AuthTokenController's docblock).
        $response = $this->postJson('/api/v1/auth/tokens', [
            'email' => 'nobody@example.com',
            'password' => 'whatever',
            'device_name' => 'test-suite',
        ]);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('email');
        $response->assertJsonFragment(['email' => ['The provided credentials are incorrect.']]);
    }

    public function test_repeated_failed_attempts_are_rate_limited(): void
    {
        $user = User::factory()->create(['password' => bcrypt('correct-password')]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/tokens', [
                'email' => $user->email,
                'password' => 'wrong-password',
                'device_name' => 'test-suite',
            ]);
        }

        $response = $this->postJson('/api/v1/auth/tokens', [
            'email' => $user->email,
            'password' => 'wrong-password',
            'device_name' => 'test-suite',
        ]);

        $response->assertStatus(429);
    }
}
