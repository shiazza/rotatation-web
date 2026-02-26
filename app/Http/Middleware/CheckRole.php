<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        // Get user from Auth (populated by FirebaseAuth middleware)
        $user = $request->user();

        if (!$user) {
             return response()->json(['message' => 'Unauthorized'], 401);
        }

        // Access role from FirebaseUser model (via magic getter or attributes)
        $userRole = $user->role ?? 'user';

        // Check if role is allowed
        // Support multiple roles passed as arguments
        if (!in_array($userRole, $roles)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return $next($request);
    }
}
