<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Resources\UserResource;
use App\Models\CustomerOrganization;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AuthController extends Controller
{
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

        // Send reset link only to active existing accounts, but always return the same
        // generic response so attackers cannot enumerate registered emails.
        if ($user && $user->is_active) {
            Password::broker()->sendResetLink(['email' => $user->email]);
        }

        return response()->json([
            'message' => 'If an account matching that email exists, a password reset link has been sent.',
        ]);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = User::where('email', $data['email'])->first();

        if ($user && ! $user->is_active) {
            return response()->json([
                'message' => 'Your account is deactivated. Please contact an administrator.',
            ], 403);
        }

        $status = Password::broker()->reset(
            [
                'email' => $data['email'],
                'password' => $data['password'],
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $data['token'],
            ],
            function (User $user, string $password): void {
                DB::transaction(function () use ($user, $password): void {
                    $user->forceFill([
                        'password' => $password,
                        'remember_token' => Str::random(60),
                    ])->save();

                    // Revoke all active Sanctum tokens and database sessions across devices.
                    $user->tokens()->delete();
                    DB::table('sessions')->where('user_id', $user->id)->delete();
                });
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json([
                'success' => false,
                'message' => __($status),
                'errors' => [
                    'email' => [__($status)],
                ],
            ], 422);
        }

        return response()->json([
            'message' => 'Password has been reset successfully. All previous sessions have been closed.',
        ]);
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
