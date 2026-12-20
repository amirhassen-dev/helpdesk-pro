<?php

namespace Tests\Feature;

use App\Mail\PasswordResetOtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_forgot_password_prevents_email_enumeration_and_inactive_accounts(): void
    {
        Mail::fake();

        User::factory()->create([
            'email' => 'active.user@example.com',
            'is_active' => true,
        ]);
        User::factory()->create([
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

        $record = DB::table('password_reset_tokens')
            ->where('email', 'active.user@example.com')
            ->first();

        $this->assertNotNull($record);
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $record->token);
        $this->assertStringNotContainsString((string) $record->token, $res1->getContent());

        Mail::assertSent(PasswordResetOtpMail::class, 1);
        Mail::assertSent(PasswordResetOtpMail::class, fn (PasswordResetOtpMail $mail): bool => $mail->hasTo('active.user@example.com'));
        Mail::assertNotSent(PasswordResetOtpMail::class, fn (PasswordResetOtpMail $mail): bool => $mail->hasTo('inactive.user@example.com'));

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'nonexistent@example.com']);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'inactive.user@example.com']);
    }

    public function test_forgot_password_is_rate_limited_after_five_attempts(): void
    {
        Mail::fake();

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
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'reset.me@example.com',
            'password' => 'OldPassword123!',
            'is_active' => true,
        ]);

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

        $otp = (string) DB::table('password_reset_tokens')
            ->where('email', 'reset.me@example.com')
            ->value('token');

        $this->assertMatchesRegularExpression('/^\d{6}$/', $otp);

        $this->postJson('/api/v1/auth/verify-otp', [
            'email' => 'reset.me@example.com',
            'otp' => $otp,
        ])->assertOk();

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'reset.me@example.com',
            'otp' => $otp,
            'password' => 'NewSecurePass456!',
            'password_confirmation' => 'NewSecurePass456!',
        ])->assertOk();

        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'reset.me@example.com']);
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);

        $this->app['auth']->forgetGuards();
        $this->withToken($oldToken1)->getJson('/api/v1/auth/me')->assertUnauthorized();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'reset.me@example.com',
            'password' => 'OldPassword123!',
        ])->assertStatus(422);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'reset.me@example.com',
            'password' => 'NewSecurePass456!',
        ])->assertOk();
    }

    public function test_reset_password_rejects_invalid_otp(): void
    {
        User::factory()->create([
            'email' => 'valid@example.com',
            'is_active' => true,
        ]);

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'valid@example.com',
            'otp' => '999999',
            'password' => 'NewSecurePass456!',
            'password_confirmation' => 'NewSecurePass456!',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['otp']);
    }

    public function test_local_log_mailer_writes_clean_single_line_otp_to_password_resets_log(): void
    {
        Mail::fake();

        $originalStoragePath = $this->app->storagePath();
        $originalEnv = $this->app['env'];
        $originalMailer = config('mail.default');
        $tempStoragePath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'helpdesk_otp_log_'.uniqid();
        File::ensureDirectoryExists($tempStoragePath.DIRECTORY_SEPARATOR.'logs');

        try {
            $this->app->useStoragePath($tempStoragePath);

            User::factory()->create([
                'email' => 'logtest@example.com',
                'is_active' => true,
            ]);

            $resetLogPath = $tempStoragePath.DIRECTORY_SEPARATOR.'logs'.DIRECTORY_SEPARATOR.'password_resets.log';

            // Production should never write local reset log files.
            $this->app['env'] = 'production';
            config(['mail.default' => 'log']);

            $this->postJson('/api/v1/auth/forgot-password', [
                'email' => 'logtest@example.com',
            ])->assertOk();

            $this->assertFileDoesNotExist($resetLogPath);

            // Local + log mailer writes a single clean line with the 6-digit OTP.
            $this->app['env'] = 'local';
            config(['mail.default' => 'log']);

            $this->postJson('/api/v1/auth/forgot-password', [
                'email' => 'logtest@example.com',
            ])->assertOk();

            $this->assertFileExists($resetLogPath);
            $lines = file($resetLogPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            $this->assertCount(1, $lines);
            $this->assertMatchesRegularExpression(
                '/^\[\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\] logtest@example\.com => OTP: \d{6} \(expires \d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\)$/',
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
