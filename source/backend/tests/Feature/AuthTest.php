<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_session_profile(): void
    {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');
    }

    public function test_registration_starts_a_participant_session_and_logout_ends_it(): void
    {
        $this->withHeader('Origin', 'http://127.0.0.1:5173');
        $input = [
            'name' => 'Tài khoản thử nghiệm',
            'email' => 'PARTICIPANT@example.test',
            'password' => 'test-password',
            'password_confirmation' => 'test-password',
        ];

        $this->postJson('/api/v1/auth/register', $input + ['role' => 'admin'])->assertUnprocessable();
        $this->postJson('/api/v1/auth/register', $input)->assertCreated()
            ->assertJsonPath('data.role', 'participant')->assertJsonMissingPath('data.password');
        $this->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.email', 'participant@example.test');
        $this->postJson('/api/v1/auth/logout')->assertOk()->assertJsonPath('data', null);
        Auth::forgetGuards();
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();

        $user = User::where('email', 'participant@example.test')->firstOrFail();
        $this->assertTrue(Hash::check($input['password'], $user->password));
    }

    public function test_login_rejects_invalid_credentials_and_accepts_valid_credentials(): void
    {
        User::factory()->create(['email' => 'member@example.test', 'password' => 'correct-password']);
        $this->withHeader('Origin', 'http://127.0.0.1:5173');

        $this->postJson('/api/v1/auth/login', [
            'email' => 'member@example.test', 'password' => 'wrong-password',
        ])->assertUnprocessable()->assertJsonPath('code', 'VALIDATION_ERROR');

        $this->postJson('/api/v1/auth/login', [
            'email' => 'member@example.test', 'password' => 'correct-password',
        ])->assertOk()->assertJsonPath('data.email', 'member@example.test');
    }
}
