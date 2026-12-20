<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Http\Resources\UserResource;
use App\Mail\PasswordResetOtpMail;
use App\Models\CustomerOrganization;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    private const OTP_EXPIRES_MINUTES = 10;

    private const MAX_OTP_ATTEMPTS = 5;
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data): User {
            $organizationId = null;

            if ($data['customer_type'] === 'company') {
                if (! empty($data['customer_organization_id'])) {
                    $organizationId = (int) $data['customer_organization_id'];
                } else {
                    $organization = CustomerOrganization::create([
                        'organization_name' => $data['organization_name'],
                        'contact_email' => $data['organization_email'] ?? $data['email'],
                        'contact_phone' => $data['organization_phone'] ?? $data['phone'],
                        'address' => $data['organization_address'] ?? null,
                        'is_active' => true,
                    ]);
                    $organizationId = $organization->id;
                }
            }

            // Public registration is strictly scoped to external Requesters.
            return User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'phone' => $data['phone'],
                'role' => 'requester',
                'user_type' => 'external',
                'department_id' => null,
                'customer_organization_id' => $organizationId,
                'is_active' => true,
            ]);
        });

        $user->load(['department', 'customerOrganization']);
        $token = $user->createToken($data['device_name'] ?? 'web-spa')->plainTextToken;

        return response()->json([
            'message' => 'Registration successful.',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid email or password.',
                'errors' => [
                    'email' => ['The provided credentials are incorrect.'],
                ],
            ], 422);
        }

        if (! $user->is_active) {
            return response()->json([
                'message' => 'Your account is deactivated. Please contact an administrator.',
            ], 403);
        }

        $user->load(['department', 'customerOrganization', 'agentProfile', 'categories']);
        $token = $user->createToken($data['device_name'] ?? 'web-spa')->plainTextToken;

        return response()->json([
            'message' => 'Login successful.',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ]);
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $email = strtolower($request->validated('email'));
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        // Generate and store OTP only for active existing accounts, while always returning
        // the exact same generic response to prevent email enumeration.
        if ($user && $user->is_active) {
            $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $expiresAt = now()->addMinutes(self::OTP_EXPIRES_MINUTES);
            $normalizedEmail = strtolower($user->email);

            DB::transaction(function () use ($normalizedEmail, $otp, $expiresAt): void {
                DB::table('password_reset_tokens')
                    ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
                    ->delete();

                DB::table('password_reset_tokens')->insert([
                    'email' => $normalizedEmail,
                    'token' => $otp,
                    'attempts' => 0,
                    'created_at' => now(),
                    'expires_at' => $expiresAt,
                ]);
            });

            Mail::to($user->email)->send(
                new PasswordResetOtpMail($user->name, $otp, self::OTP_EXPIRES_MINUTES)
            );

            // In local development with log mailer, write a clean 1-line OTP log entry.
            if (app()->environment('local') && config('mail.default') === 'log') {
                $logDir = storage_path('logs');
                File::ensureDirectoryExists($logDir);
                $line = sprintf(
                    "[%s] %s => OTP: %s (expires %s)%s",
                    now()->format('Y-m-d H:i:s'),
                    $normalizedEmail,
                    $otp,
                    $expiresAt->format('Y-m-d H:i:s'),
                    PHP_EOL
                );
                File::append($logDir.DIRECTORY_SEPARATOR.'password_resets.log', $line);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'If an account with that email exists, a 6-digit reset code has been generated.',
        ]);
    }

    public function verifyOtp(VerifyOtpRequest $request): JsonResponse
    {
        $data = $request->validated();
        $error = $this->validateResetOtp(strtolower($data['email']), (string) $data['otp']);

        if ($error !== null) {
            return $error;
        }

        return response()->json([
            'success' => true,
            'message' => 'Code verified. You may now set a new password.',
        ]);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $data = $request->validated();
        $email = strtolower($data['email']);
        $otp = (string) $data['otp'];

        $errorResponse = DB::transaction(function () use ($email, $otp, $data): ?JsonResponse {
            $error = $this->validateResetOtp($email, $otp, lockForUpdate: true);
            if ($error !== null) {
                return $error;
            }

            $user = User::whereRaw('LOWER(email) = ?', [$email])->first();
            if (! $user || ! $user->is_active) {
                DB::table('password_reset_tokens')->whereRaw('LOWER(email) = ?', [$email])->delete();

                return $this->otpErrorResponse(
                    'The reset code has expired or is invalid. Please request a new one.'
                );
            }

            $user->forceFill([
                'password' => $data['password'],
                'remember_token' => Str::random(60),
            ])->save();

            // Single-use OTP cleanup + revoke all existing Sanctum tokens and sessions.
            DB::table('password_reset_tokens')->whereRaw('LOWER(email) = ?', [$email])->delete();
            $user->tokens()->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();

            return null;
        });

        if ($errorResponse !== null) {
            return $errorResponse;
        }

        return response()->json([
            'success' => true,
            'message' => 'Your password has been reset successfully. Please sign in.',
        ]);
    }

    private function validateResetOtp(string $email, string $otp, bool $lockForUpdate = false): ?JsonResponse
    {
        $query = DB::table('password_reset_tokens')->whereRaw('LOWER(email) = ?', [$email]);
        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        $record = $query->first();

        if (! $record || ! $record->expires_at || now()->greaterThan(Carbon::parse($record->expires_at))) {
            if ($record) {
                DB::table('password_reset_tokens')->where('email', $record->email)->delete();
            }

            return $this->otpErrorResponse(
                'The reset code has expired or is invalid. Please request a new one.'
            );
        }

        if ((int) $record->attempts >= self::MAX_OTP_ATTEMPTS) {
            DB::table('password_reset_tokens')->where('email', $record->email)->delete();

            return $this->otpErrorResponse(
                'Too many failed attempts. Please request a new reset code.'
            );
        }

        if (! hash_equals((string) $record->token, $otp)) {
            $nextAttempts = (int) $record->attempts + 1;

            if ($nextAttempts >= self::MAX_OTP_ATTEMPTS) {
                DB::table('password_reset_tokens')->where('email', $record->email)->delete();

                return $this->otpErrorResponse(
                    'Too many failed attempts. Please request a new reset code.'
                );
            }

            DB::table('password_reset_tokens')
                ->where('email', $record->email)
                ->update(['attempts' => $nextAttempts]);

            return $this->otpErrorResponse(
                'Invalid reset code. Please check and try again.'
            );
        }

        return null;
    }

    private function otpErrorResponse(string $message): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => [
                'otp' => [$message],
            ],
        ], 422);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->load(['department', 'customerOrganization', 'agentProfile', 'categories']);

        return response()->json([
            'user' => new UserResource($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Logged out successfully.',
        ]);
    }
}
