<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\FirebaseService;
use App\Models\FirebaseUser;
use Kreait\Firebase\Exception\Auth\FailedToVerifyToken;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Auth;

class FirebaseAuth
{
    protected $auth;
    protected $firestore;

    public function __construct(FirebaseService $firebase)
    {
        $this->auth = $firebase->getAuth();
        $this->firestore = $firebase->getFirestore()->database();
    }

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        
        // Fallback: Check header manually if bearerToken() failed
        if (!$token) {
            $header = $request->header('Authorization');
            if ($header && str_starts_with($header, 'Bearer ')) {
                $token = substr($header, 7);
            }
        }

        // Fallback: Check query string or body for 'api_token' (common in older apps or for debugging)
        if (!$token) {
            $token = $request->input('api_token');
        }
        
        // Debug Logging
        if (config('app.debug')) {
            \Illuminate\Support\Facades\Log::info('FirebaseAuth Check', [
                'has_token' => !empty($token),
                'token_snippet' => substr($token ?? '', 0, 10) . '...',
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'headers' => $request->headers->all()
            ]);
        }

        if (!$token) {
            return response()->json(['message' => 'Unauthorized: No Token Provided'], 401);
        }

        try {
            $uid = null;

            // Check if token looks like a JWT (Firebase ID Token)
            if (substr_count($token, '.') === 2) {
                try {
                    $verifiedIdToken = $this->auth->verifyIdToken($token);
                    $uid = $verifiedIdToken->claims()->get('sub');
                } catch (\Exception $e) {
                    // Fallback to check API token if JWT verification fails (e.g. expired or invalid signature)
                    // but usually if it looks like JWT and fails, it's just invalid.
                    // However, we can double check API token just in case.
                }
            }

            // If not verified as JWT or not a JWT, check as API Token
            if (!$uid) {
                // Ensure token is safe for Firestore document lookup (no slashes)
                if (empty($token) || str_contains($token, '/')) {
                     throw new FailedToVerifyToken('Token format is invalid.');
                }

                $apiTokenDoc = $this->firestore->collection('api_tokens')->document($token)->snapshot();
                if ($apiTokenDoc->exists()) {
                    $uid = $apiTokenDoc->data()['user_id'];
                } else {
                    throw new FailedToVerifyToken('Token is invalid or expired.');
                }
            }
            
            // Fetch user role from Firestore
            $userDoc = $this->firestore->collection('users')->document($uid)->snapshot();
            if (!$userDoc->exists()) {
                // Optionally create user or fail
                return response()->json(['message' => 'User not found'], 401);
            }
            
            $userData = $userDoc->data();
            $request->merge(['user_id' => $uid, 'user_role' => $userData['role'] ?? 'user']);
            
            // Hydrate FirebaseUser and set as Authenticated
            $user = new FirebaseUser(array_merge(['id' => $uid], $userData));
            
            // Set for the current request
            Auth::setUser($user);
            
        } catch (FailedToVerifyToken $e) {
            return response()->json(['message' => 'Invalid Token: '.$e->getMessage()], 401);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Unauthorized: ' . $e->getMessage()], 401);
        }

        return $next($request);
    }
}
