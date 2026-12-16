<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_prevents_email_enumeration_and_inactive_accounts(): void
    {
        Notification::fake();

        $activeUser = User::factory()->create([
            'email' => 'active.user@example.com',
            'is_active' => true,
        ]);
        $inactiveUser = User::factory()->create([
            'email' => 'inactive.user@example.com',
            'is_active' => false,
        ]);

        // Valid active email
        $res1 = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'active.user@example.com',
        ])->assertOk();

        // Unknown email -> exact same status & message (anti-enumeration)
        $res2 = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'nonexistent@example.com',
        ])->assertOk();

        // Inactive account -> exact same status & message, no email sent
        $res3 = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'inactive.user@example.com',
        ])->assertOk();

        $this->assertSame($res1->json('message'), $res2->json('message'));
        $this->assertSame($res1->json('message'), $res3->json('message'));

        Notification::assertSentTo($activeUser, ResetPassword::class, function (ResetPassword $notification) use ($activeUser) {
            $mail = $notification->toMail($activeUser);
            $this->assertStringStartsWith('http://localhost:5173/reset-password?token=', $mail->actionUrl);
            $this->assertStringContainsString('email='.urlencode($activeUser->email), $mail->actionUrl);

            return true;
        });

        Notification::assertNotSentTo($inactiveUser, ResetPassword::class);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'active.user@example.com']);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'nonexistent@example.com']);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'inactive.user@example.com']);
    }

    public function test_forgot_password_is_rate_limited_after_five_attempts(): void
    {
        Notification::fake();

        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/api/v1/auth/forgot-password', [
                'email' => "unknown{$i}@example.com",
            ])->assertOk();
        }

        // 6th attempt within 1 minute is blocked with 429 Too Many Requests
        $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'unknown6@example.com',
        ])->assertStatus(429);
    }

    public function test_reset_password_updates_password_and_closes_all_old_sessions_and_tokens(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'reset.me@example.com',
            'password' => 'old-password-123',
            'is_active' => true,
        ]);

        // Create 2 active Sanctum tokens + 1 DB session row representing old logins
        $oldToken1 = $user->createToken('laptop')->plainTextToken;
        $user->createToken('mobile');

        DB::table('sessions')->insert([
            'id' => 'old-session-id-123',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        $this->postJson('/api/v1/auth/forgot-password', [
            'email' => 'reset.me@example.com',
        ])->assertOk();

        $capturedToken = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$capturedToken) {
            $capturedToken = $notification->token;

            return true;
        });

        $this->assertNotNull($capturedToken);

        // Reset password using token + email from Vue URL
        $this->postJson('/api/v1/auth/reset-password', [
            'token' => $capturedToken,
            'email' => 'reset.me@example.com',
            'password' => 'new-secure-password-456',
            'password_confirmation' => 'new-secure-password-456',
        ])->assertOk();

        // Token deleted from password_reset_tokens
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'reset.me@example.com']);

        // All old Sanctum tokens and DB sessions revoked
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);

        // Old Sanctum token is rejected
        $this->app['auth']->forgetGuards();
        $this->withToken($oldToken1)->getJson('/api/v1/auth/me')->assertUnauthorized();

        // Old password fails, new password succeeds
        $this->postJson('/api/v1/auth/login', [
            'email' => 'reset.me@example.com',
            'password' => 'old-password-123',
        ])->assertStatus(422);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'reset.me@example.com',
            'password' => 'new-secure-password-456',
        ])->assertOk();
    }

    public function test_reset_password_rejects_invalid_token(): void
    {
        User::factory()->create([
            'email' => 'valid@example.com',
            'is_active' => true,
        ]);

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => 'invalid-token-value',
            'email' => 'valid@example.com',
            'password' => 'new-secure-password-456',
            'password_confirmation' => 'new-secure-password-456',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_local_log_mailer_writes_clean_single_line_to_password_resets_log(): void
    {
        Mail::fake();

        $originalStoragePath = $this->app->storagePath();
        $originalEnv = $this->app['env'];
        $originalMailer = config('mail.default');
        $tempStoragePath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'helpdesk_reset_log_'.uniqid();
        File::ensureDirectoryExists($tempStoragePath.DIRECTORY_SEPARATOR.'logs');

        try {
            $this->app->useStoragePath($tempStoragePath);

            $user = User::factory()->create([
                'email' => 'logtest@example.com',
                'is_active' => true,
            ]);

            // Production should never write local reset log files.
            $this->app['env'] = 'production';
            config(['mail.default' => 'log']);

            $this->postJson('/api/v1/auth/forgot-password', [
                'email' => 'logtest@example.com',
            ])->assertOk();

            $resetLogPath = $tempStoragePath.DIRECTORY_SEPARATOR.'logs'.DIRECTORY_SEPARATOR.'password_resets.log';
            $this->assertFileDoesNotExist($resetLogPath);

            // Local + log mailer writes a single clean line with the Vue reset URL.
            $this->app['env'] = 'local';
            config(['mail.default' => 'log']);

            $this->postJson('/api/v1/auth/forgot-password', [
                'email' => 'logtest@example.com',
            ])->assertOk();

            $this->assertFileExists($resetLogPath);
            $lines = file($resetLogPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $this->assertCount(1, $lines);
            $this->assertMatchesRegularExpression(
                '/^\[\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\] logtest@example\.com => http:\/\/localhost:5173\/reset-password\?token=[^&]+&email=logtest%40example\.com$/',
                $lines[0]
            );
        } finally {
            $this->app->useStoragePath($originalStoragePath);
            $this->app['env'] = $originalEnv;
            config(['mail.default' => $originalMailer]);
            File::deleteDirectory($tempStoragePath);
        }
    }
}
