<?php

namespace Tests\Feature;

use App\Mail\PasswordResetOtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthAndRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_forces_requester_external_and_hides_sensitive_fields(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Public Registrant',
            'email' => 'public.reg@example.com',
            'phone' => '+251911009988',
            'password' => 'StrongPass123!',
            'password_confirmation' => 'StrongPass123!',
            'customer_type' => 'individual',
            'role' => 'admin',
            'user_type' => 'internal',
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.role', 'requester')
            ->assertJsonPath('user.user_type', 'external')
            ->assertJsonMissingPath('user.password')
            ->assertJsonMissingPath('user.remember_token');

        $this->assertDatabaseHas('users', [
            'email' => 'public.reg@example.com',
            'role' => 'requester',
            'user_type' => 'external',
        ]);

        // Me endpoint also never exposes password or remember_token
        $token = $response->json('token');
        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonMissingPath('user.password')
            ->assertJsonMissingPath('user.remember_token');
    }

    public function test_deactivated_user_is_blocked_from_login_and_existing_sanctum_tokens(): void
    {
        $user = User::factory()->create([
            'email' => 'deactivated@example.com',
            'password' => 'SecretPass123!',
            'role' => 'requester',
            'user_type' => 'external',
            'is_active' => true,
        ]);

        $existingToken = $user->createToken('web-spa')->plainTextToken;

        $user->update(['is_active' => false]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'deactivated@example.com',
            'password' => 'SecretPass123!',
        ])->assertForbidden();

        $this->withToken($existingToken)
            ->getJson('/api/v1/auth/me')
            ->assertForbidden();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_role_middleware_returns_403_for_requester_and_agent_on_admin_routes(): void
    {
        $requester = User::factory()->create(['role' => 'requester', 'user_type' => 'external']);
        $agent = User::factory()->create(['role' => 'agent', 'user_type' => 'internal']);

        $adminEndpoints = [
            '/api/v1/admin/dashboard',
            '/api/v1/admin/agents',
            '/api/v1/admin/users',
            '/api/v1/admin/reports',
        ];

        foreach ($adminEndpoints as $uri) {
            $this->actingAs($requester, 'sanctum')->getJson($uri)->assertForbidden();
            $this->actingAs($agent, 'sanctum')->getJson($uri)->assertForbidden();
        }
    }

    public function test_login_endpoint_enforces_rate_limiting(): void
    {
        User::factory()->create([
            'email' => 'ratelimit@example.com',
            'password' => 'CorrectPass123!',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/login', [
                'email' => 'ratelimit@example.com',
                'password' => 'WrongPass!',
            ])->assertStatus(422);
        }

        $this->postJson('/api/v1/auth/login', [
            'email' => 'ratelimit@example.com',
            'password' => 'WrongPass!',
        ])->assertStatus(429);
    }

    public function test_otp_password_reset_enforces_expiry_attempts_and_revokes_tokens(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'reset.tokens@example.com',
            'password' => 'OldPassword123!',
            'is_active' => true,
        ]);

        $oldToken = $user->createToken('desktop-browser')->plainTextToken;
        $user->createToken('mobile-browser');
        $this->assertDatabaseCount('personal_access_tokens', 2);

        // 1. Request OTP -> stores 6-digit numeric OTP, never leaks in JSON response.
        $forgotRes = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'reset.tokens@example.com',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'If an account with that email exists, a 6-digit reset code has been generated.');

        $record = DB::table('password_reset_tokens')
            ->where('email', 'reset.tokens@example.com')
            ->first();

        $this->assertNotNull($record);
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $record->token);
        $this->assertSame(0, (int) $record->attempts);
        $this->assertNotNull($record->expires_at);
        $this->assertStringNotContainsString((string) $record->token, $forgotRes->getContent());

        Mail::assertSent(PasswordResetOtpMail::class, fn (PasswordResetOtpMail $mail): bool => $mail->hasTo('reset.tokens@example.com') && $mail->otp === (string) $record->token);

        $otp = (string) $record->token;
        $wrongOtp = $otp === '000000' ? '999999' : '000000';

        // 2. Wrong OTP fails 422, increments attempts, and does NOT change password.
        $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'reset.tokens@example.com',
            'otp' => $wrongOtp,
            'password' => 'NewPassword456!',
            'password_confirmation' => 'NewPassword456!',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['otp']);

        $this->assertSame(
            1,
            (int) DB::table('password_reset_tokens')->where('email', 'reset.tokens@example.com')->value('attempts')
        );
        $this->assertTrue(Hash::check('OldPassword123!', $user->fresh()->password));

        // 3. After 5 failed attempts total, OTP record is deleted/invalidated.
        for ($i = 2; $i <= 5; $i++) {
            $this->postJson('/api/v1/auth/verify-otp', [
                'email' => 'reset.tokens@example.com',
                'otp' => $wrongOtp,
            ])->assertStatus(422)
                ->assertJsonValidationErrors(['otp']);
        }

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'reset.tokens@example.com']);

        // Advance past the 1-minute per-endpoint rate-limit window before testing expiry & happy path.
        $this->travel(61)->seconds();

        // 4. Expired OTP fails with 422 and is removed.
        DB::table('password_reset_tokens')->insert([
            'email' => 'reset.tokens@example.com',
            'token' => '123456',
            'attempts' => 0,
            'created_at' => now()->subMinutes(15),
            'expires_at' => now()->subMinute(),
        ]);

        $this->postJson('/api/v1/auth/verify-otp', [
            'email' => 'reset.tokens@example.com',
            'otp' => '123456',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['otp']);

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'reset.tokens@example.com']);

        // 5. Fresh valid OTP succeeds via verify-otp and reset-password, deletes OTP, revokes tokens.
        DB::table('password_reset_tokens')->insert([
            'email' => 'reset.tokens@example.com',
            'token' => '654321',
            'attempts' => 0,
            'created_at' => now(),
            'expires_at' => now()->addMinutes(10),
        ]);

        $this->postJson('/api/v1/auth/verify-otp', [
            'email' => 'reset.tokens@example.com',
            'otp' => '654321',
        ])->assertOk()
            ->assertJsonPath('success', true);

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'reset.tokens@example.com',
            'otp' => '654321',
            'password' => 'NewPassword456!',
            'password_confirmation' => 'NewPassword456!',
        ])->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'reset.tokens@example.com']);
        $this->assertTrue(Hash::check('NewPassword456!', $user->fresh()->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->app['auth']->forgetGuards();

        $this->withToken($oldToken)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_sanctum_token_expires_after_five_minutes_of_inactivity_and_slides_when_active(): void
    {
        $user = User::factory()->create([
            'is_active' => true,
        ]);

        // Active token (idle 4 minutes < 5 minutes limit) should remain valid and refresh last_used_at.
        $activeNewToken = $user->createToken('active-spa');
        $activeTokenModel = $activeNewToken->accessToken;
        $activeTokenModel->forceFill([
            'last_used_at' => now()->subMinutes(4),
        ])->save();

        $this->withToken($activeNewToken->plainTextToken)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('user.id', $user->id);

        $activeTokenModel->refresh();
        $this->assertTrue($activeTokenModel->last_used_at->greaterThan(now()->subMinute()));

        $this->app['auth']->forgetGuards();

        // Idle token (>= 5 minutes) must return 401 SESSION_IDLE_TIMEOUT and revoke the token.
        $idleNewToken = $user->createToken('idle-spa');
        $idleTokenModel = $idleNewToken->accessToken;
        $idleTokenModel->forceFill([
            'last_used_at' => now()->subMinutes(5)->subSecond(),
        ])->save();

        $this->withToken($idleNewToken->plainTextToken)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'SESSION_IDLE_TIMEOUT')
            ->assertJsonPath('message', 'Session expired due to 5 minutes of inactivity. Please sign in again.');

        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $idleTokenModel->id,
        ]);

        $this->app['auth']->forgetGuards();

        $this->withToken($idleNewToken->plainTextToken)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }
}
