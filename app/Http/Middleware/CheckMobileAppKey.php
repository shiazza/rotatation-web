<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckMobileAppKey
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check for Custom Header 'X-Rotation-Mobile-Key'
        // This key is stored in .env as MOBILE_APP_KEY
        $mobileKey = config('app.mobile_app_key');
        
        // Check both old header (for backward compat if needed) and new one
        $requestKey = $request->header('X-Rotation-Mobile-Key') ?? $request->header('X-Mobile-App-Key');
        
        // DEBUG LOGGING
        \Illuminate\Support\Facades\Log::info('Mobile Key Check', [
            'expected' => $mobileKey,
            'received' => $requestKey,
            'ip' => $request->ip()
        ]);

        if (!$mobileKey || $requestKey !== $mobileKey) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized: Invalid Mobile App Key. Access Restricted.',
                'code' => 403
            ], 403);
        }

        return $next($request);
    }
}
