<?php
// filepath: app/Http/Controllers/Auth/AuthenticatedSessionController.php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

use Illuminate\Validation\ValidationException;

class AuthenticatedSessionController extends Controller
{
    protected $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request)
    {
        $credentials = $request->validated();
        
        \Illuminate\Support\Facades\Log::info('Login Attempt', ['email' => $request->input('email')]);

        // Custom authentication logic using Firestore via UserService
        try {
            // Find user in Firestore and verify password
            $result = $this->userService->authenticate(
                $request->input('email'),
                $request->input('password'),
                $request->input('fcm_token')
            );
            
            // Store FCM Token
            if ($request->has('fcm_token')) {
                $this->userService->storeFcmToken($result['user']['id'], $request->input('fcm_token'));
            }

            if ($request->wantsJson()) {
                $user = $result['user'];
                $token = $result['token'];

                $userData = [
                    'id' => (string)$user['id'], // Ensure ID is string for Dart
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'photo_url' => $user['photo_url'] ?? null,
                    'role' => $user['role'] ?? 'student',
                ];

                // Return flat structure for easier parsing in Flutter, 
                // but also keep 'data' for consistency if needed.
                return response()->json([
                    'status' => 'success',
                    'message' => 'Login Berhasil',
                    'token' => $token,
                    'user' => $userData,
                    'data' => [
                        'token' => $token,
                        'user' => $userData
                    ]
                ], 200);
            }

            // Login the user in session
            $user = new \App\Models\FirebaseUser($result['user']);
            Auth::login($user);

            // Regenerate session to prevent fixation
            $request->session()->regenerate();

            return redirect()->intended(route('dashboard', absolute: false));

        } catch (ValidationException $e) {
            // Get the specific validation message (e.g. "Password salah")
            $msg = $e->validator->errors()->first();
            
            if ($request->wantsJson()) {
                // Return 401 for auth failure, or 422 for validation
                // Since it's login, user expects "Wrong Password"
                return $this->errorResponse($msg, 401);
            }

            return back()->withErrors($e->errors())->onlyInput('email');

        } catch (\Exception $e) {
            if ($request->wantsJson()) {
                return $this->errorResponse('Login Gagal: ' . $e->getMessage(), 500);
            }

            return back()->withErrors([
                'email' => $e->getMessage(),
            ])->onlyInput('email');
        }
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): JsonResponse
    {
        // For API, logout is client-side token deletion usually.
        // But if session based:
        if ($request->wantsJson()) {
            $token = $request->bearerToken();
            if ($token) {
                // Delete from Firestore
                $this->userService->revokeApiToken($token);
            }
            return $this->successResponse(null, 'Berhasil Logout');
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $this->successResponse(null, 'Berhasil Logout');
    }
}