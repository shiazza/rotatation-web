<?php

namespace App\Http\Controllers;

use App\Services\MentalHealthService;
use App\Services\SocialService;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CurhatController extends Controller
{
    protected $mentalHealthService;
    protected $socialService;

    public function __construct(MentalHealthService $mentalHealthService, SocialService $socialService)
    {
        $this->mentalHealthService = $mentalHealthService;
        $this->socialService = $socialService;
    }

    public function index(Request $request)
    {
        try {
            $limit = (int) $request->input('limit', 20);
            $page = (int) $request->input('page', 1);
            $offset = ($page - 1) * $limit;
            $tag = $request->input('tag');
            
            $user = $request->user();
            $userId = $user ? $user->id : $request->input('user_id');

            $curhats = $this->mentalHealthService->getCurhats($limit, $tag, $userId, $offset);
            
            if ($request->wantsJson()) {
                return $this->successResponse($curhats);
            }
            
            return view('mood.index', ['curhats' => $curhats]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Curhat Index Error: ' . $e->getMessage());
            \Illuminate\Support\Facades\Log::error($e->getTraceAsString());
            if ($request->wantsJson()) {
                return $this->errorResponse('Internal Server Error: ' . $e->getMessage(), 500);
            }
            throw $e;
        }
    }

    public function store(Request $request)
    {
        try {
            $user = $request->user();
            $userId = $user ? $user->id : $request->input('user_id');
            
            if (!$userId) {
                if ($request->wantsJson()) {
                    return response()->json(['message' => 'Unauthenticated'], 401);
                }
                return redirect()->route('login');
            }

            $validated = $request->validate([
                'content' => 'required|string|max:5000',
                'is_anonymous' => 'sometimes|boolean',
                'allow_comments' => 'sometimes|boolean',
                'mood_id' => 'nullable|string',
                'category_id' => 'nullable|string',
                'category' => 'nullable|string', // Keep for backward compatibility or web
                'mood' => 'nullable|string' // Keep for backward compatibility or web
            ]);

            // Default values if not present (Mobile sends 0/1 for booleans, Laravel handles 'boolean' validation)
            $validated['is_anonymous'] = $request->boolean('is_anonymous');
            $validated['allow_comments'] = $request->has('allow_comments') ? $request->boolean('allow_comments') : true;

            // Add user info for denormalization/response
            if ($user) {
                $validated['user_name'] = $user->name;
                $validated['user_avatar'] = $user->avatar ?? null;
            } else {
                $validated['user_name'] = 'User ' . substr($userId, 0, 4);
                $validated['user_avatar'] = null;
            }

            $curhat = $this->mentalHealthService->createCurhat($userId, $validated);
            
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Curhat berhasil dibuat.',
                    'data' => $curhat
                ], 201);
            }

            return redirect()->back()->with('success', 'Curhat posted successfully!');
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Curhat Store Error: ' . $e->getMessage());
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Internal Server Error: ' . $e->getMessage()
                ], 500);
            }
            throw $e;
        }
    }

    public function show(Request $request, string $id)
    {
        // Fetch raw data
        $curhat = $this->mentalHealthService->getCurhat($id);
        
        if (!$curhat) {
            if ($request->wantsJson()) {
                return $this->errorResponse('Curhat tidak ditemukan', 404);
            }
            return redirect()->route('curhat-mood')->with('error', 'Curhat not found');
        }

        // Transform for view if needed (though blade can handle array)
        // Ensure keys exist
        $curhat['mood'] = $curhat['mood'] ?? 'neutral';
        $curhat['supports_count'] = $curhat['supports_count'] ?? ($curhat['likes_count'] ?? 0);
        
        $userId = $request->user()->id;
        $sort = $request->input('sort', 'popular');
        $comments = $this->socialService->getComments('curhat', $id, 50, $sort);
        $isLiked = $this->socialService->hasLiked($userId, 'curhat', $id);
        $isSupported = $this->socialService->hasSupported($userId, 'curhat', $id);

        if ($request->wantsJson()) {
            return $this->successResponse([
                'curhat' => $curhat,
                'comments' => $comments,
                'isLiked' => $isLiked,
                'isSupported' => $isSupported
            ]);
        }

        return view('mood.show', [
            'curhat' => $curhat,
            'comments' => $comments,
            'isLiked' => $isLiked,
            'isSupported' => $isSupported,
            'currentSort' => $sort
        ]);
    }

    public function destroy(Request $request, string $id)
    {
        $user = $request->user();
        $userId = $user ? $user->id : $request->input('user_id');
        // Get role from user object if available, or request input
        $userRole = ($user && isset($user->role)) ? $user->role : ($request->input('user_role') ?? 'user');
        
        $deleted = $this->mentalHealthService->deleteCurhat($id, $userId, $userRole);
        
        if (!$deleted) {
            if ($request->wantsJson()) {
                return $this->errorResponse('Gagal Hapus: Curhat tidak ditemukan atau bukan milik Anda.', 403);
            }
            return redirect()->back()->with('error', 'Gagal Hapus: Curhat tidak ditemukan atau bukan milik Anda.');
        }
        
        if ($request->wantsJson()) {
            return $this->successResponse(null, 'Curhat berhasil dihapus.');
        }
        return redirect()->route('curhat-mood')->with('success', 'Curhat deleted successfully');
    }
}
