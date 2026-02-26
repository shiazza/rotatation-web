<?php
// filepath: app/Http/Controllers/Auth/RegisteredUserController.php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\FirebaseUser;
use App\Services\UserService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    protected $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        // Create User via Service (checks duplicate email inside or throws exception)
        try {
            $userData = $this->userService->createUser([
                'name' => $request->name,
                'email' => $request->email,
                'password' => $request->password, // Service will hash it
                'role' => 'user', // Default role
            ]);
        } catch (\Exception $e) {
             if ($request->wantsJson()) {
                 return $this->errorResponse('Registrasi Gagal: ' . $e->getMessage(), 422, ['email' => [$e->getMessage()]]);
             }
             return back()->withErrors(['email' => 'Registration failed: ' . $e->getMessage()]);
        }

        $user = new FirebaseUser((array) $userData);

        event(new Registered($user));

        Auth::login($user);

        if ($request->wantsJson()) {
            return $this->successResponse([
                'user' => $userData,
                'token' => $userData['id'] // Or generate a token
            ], 'Registrasi Berhasil', 201);
        }

        return redirect(route('dashboard', absolute: false));
    }
}