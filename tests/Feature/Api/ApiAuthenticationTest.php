<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class ApiAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_returns_token_and_token_can_be_revoked(): void
    {
        $user = User::factory()->create([
            'email' => 'api-user@example.com',
            'role' => 'user',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'api-user@example.com',
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJsonPath('user.email', 'api-user@example.com')
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role']]);

        $headers = $this->authHeaders($response->json('token'));

        $this->getJson('/api/me', $headers)
            ->assertOk()
            ->assertJsonPath('user.id', $user->id);

        $this->postJson('/api/logout', [], $headers)->assertOk();

        // Guard perlu di-reset agar token yang sudah dihapus benar-benar ditolak.
        Auth::forgetGuards();
        $this->getJson('/api/me', $headers)->assertUnauthorized();
    }

    public function test_wrong_credentials_return_json_422(): void
    {
        User::factory()->create(['email' => 'api-user@example.com']);

        $this->postJson('/api/login', [
            'email' => 'api-user@example.com',
            'password' => 'salah',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_protected_endpoint_returns_json_401_without_token(): void
    {
        $this->getJson('/api/tickets')->assertUnauthorized();
    }

    public function test_login_validation_is_json_422(): void
    {
        $this->postJson('/api/login', [])->assertUnprocessable();
    }

    public function test_api_login_is_throttled_after_five_attempts(): void
    {
        User::factory()->create(['email' => 'api-user@example.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', [
                'email' => 'api-user@example.com',
                'password' => 'salah',
            ]);
        }

        $this->postJson('/api/login', [
            'email' => 'api-user@example.com',
            'password' => 'salah',
        ])->assertStatus(429);
    }

    /**
     * @return array<string, string>
     */
    private function authHeaders(string $token): array
    {
        return ['Authorization' => 'Bearer '.$token];
    }
}
