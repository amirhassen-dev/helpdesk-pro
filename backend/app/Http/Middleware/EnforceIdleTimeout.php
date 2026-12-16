<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class EnforceIdleTimeout
{
    /**
     * Revoke Sanctum tokens that have been idle for >= SESSION_IDLE_TIMEOUT_MINUTES.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->user()?->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $timeoutMinutes = max(1, (int) config('sanctum.idle_timeout_minutes', 5));
            $lastActivity = $request->attributes->get('sanctum_token_last_activity')
                ?? $token->last_used_at
                ?? $token->created_at;

            if ($lastActivity !== null && $lastActivity->diffInSeconds(now(), false) >= ($timeoutMinutes * 60)) {
                $token->delete();

                return response()->json([
                    'success' => false,
                    'message' => "Session expired due to {$timeoutMinutes} minutes of inactivity. Please sign in again.",
                    'code' => 'SESSION_IDLE_TIMEOUT',
                ], 401);
            }
        }

        return $next($request);
    }
}
