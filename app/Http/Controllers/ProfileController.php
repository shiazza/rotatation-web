<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Models\FirebaseUser;
use App\Services\CommunityService;
use App\Services\MentalHealthService;
use App\Services\UserService;

class ProfileController extends Controller
{
    protected $communityService;
    protected $mentalHealthService;
    protected $userService;

    public function __construct(CommunityService $communityService, MentalHealthService $mentalHealthService, UserService $userService)
    {
        $this->communityService = $communityService;
        $this->mentalHealthService = $mentalHealthService;
        $this->userService = $userService;
    }

    public function show(Request $request)
    {
        $user = Auth::user();
        
        $posts = $this->communityService->getUserPosts($user->id);
        $curhats = $this->mentalHealthService->getUserCurhats($user->id);
        
        if ($request->wantsJson()) {
            return $this->successResponse([
                'user' => $user,
                'posts' => $posts,
                'curhats' => $curhats
            ]);
        }

        return view('profile.show', compact('user', 'posts', 'curhats'));
    }

    public function edit()
    {
        $user = Auth::user();
        return view('profile.edit', compact('user'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();
        
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255', // Removed unique check as it requires DB table
            'photo' => 'nullable|image|max:2048', // Allow image upload
            'bio' => 'nullable|string|max:500',
        ]);

        $data = $request->only(['name', 'email', 'bio']);

        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('public/profiles');
            $data['photo'] = Storage::url($path);
        }

        $this->userService->updateUser($user->id, $data);

        if ($request->wantsJson()) {
            return $this->successResponse(
                array_merge($user->toArray(), $data),
                'Profil berhasil diperbarui.'
            );
        }

        return redirect()->route('profile.show')->with('success', 'Profile updated successfully!');
    }
}
