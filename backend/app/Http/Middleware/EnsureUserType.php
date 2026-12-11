<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserType
{
    /**
     * Allow access only if the authenticated user matches one of the allowed user types.
     */
    public function handle(Request $request, Closure $next, string ...$types): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->user_type, $types, true)) {
            return response()->json([
                'message' => 'Forbidden. Your account type is not permitted to access this resource.',
            ], 403);
        }

        return $next($request);
    }
}
