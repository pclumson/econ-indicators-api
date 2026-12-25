<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndLimitsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_token_works_until_it_is_revoked(): void
    {
        $user = User::factory()->create();
        $token = $this->postJson('/api/tokens', ['email' => $user->email, 'password' => 'password'])
            ->assertCreated()->json('token');

        $this->withToken($token)->deleteJson('/api/tokens/current')->assertNoContent();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->deleteJson('/api/tokens/current')->assertUnauthorized();
    }

    public function test_an_expired_token_is_refused(): void
    {
        $user = User::factory()->create();
        $token = $this->postJson('/api/tokens', ['email' => $user->email, 'password' => 'password'])->json('token');

        $this->travel(31)->days();
        $this->withToken($token)->deleteJson('/api/tokens/current')->assertUnauthorized();
    }

    public function test_bad_credentials_get_the_same_answer_for_known_and_unknown_users(): void
    {
        $user = User::factory()->create();

        $known = $this->postJson('/api/tokens', ['email' => $user->email, 'password' => 'wrong'])->assertUnprocessable();
        $unknown = $this->postJson('/api/tokens', ['email' => 'nobody@example.com', 'password' => 'wrong'])->assertUnprocessable();

        $this->assertSame($known->json(), $unknown->json());
    }

    public function test_login_attempts_are_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/tokens', ['email' => 'nobody@example.com', 'password' => 'wrong'])->assertUnprocessable();
        }

        $this->postJson('/api/tokens', ['email' => 'nobody@example.com', 'password' => 'wrong'])->assertTooManyRequests();
    }

    public function test_the_api_is_limited_to_60_requests_a_minute(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/indicators')->assertOk();
        }

        $this->getJson('/api/indicators')->assertTooManyRequests()->assertHeader('Retry-After');
    }

    public function test_the_user_command_creates_a_user_and_enforces_password_length(): void
    {
        $prompt = 'Password (at least 12 characters)';

        $this->artisan('user:create a@example.com')->expectsQuestion($prompt, 'short')->assertFailed();
        $this->assertDatabaseEmpty('users');

        $this->artisan('user:create a@example.com')->expectsQuestion($prompt, 'long-enough-password')->assertSuccessful();
        $this->postJson('/api/tokens', ['email' => 'a@example.com', 'password' => 'long-enough-password'])->assertCreated();
    }
}
