<?php

namespace App\Http\Controllers;

use App\Services\SocialService;
use App\Traits\ApiResponser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InteractionController extends Controller
{
    use ApiResponser;

    protected $socialService;

    public function __construct(SocialService $socialService)
    {
        $this->socialService = $socialService;
    }

    // Web Actions
    public function like(Request $request)
    {
        $userId = $request->user()->id;
        $targetType = $request->input('target_type');
        $targetId = $request->input('target_id');
        
        $result = $this->socialService->toggleLike($userId, $targetType, $targetId);
        
        if ($request->wantsJson()) {
            return $this->successResponse($result, 'Like updated');
        }

        return back();
    }

    public function support(Request $request)
    {
        $userId = $request->user()->id;
        $targetType = $request->input('target_type');
        $targetId = $request->input('target_id');
        
        $result = $this->socialService->toggleSupport($userId, $targetType, $targetId);
        
        if ($request->wantsJson()) {
            return $this->successResponse($result, 'Support updated');
        }

        return back();
    }

    public function comment(Request $request)
    {
        $userId = $request->user()->id;
        $request->validate([
            'content' => 'required|string|max:1000',
            'target_type' => 'required|string',
            'target_id' => 'required|string',
            'parent_id' => 'nullable|string',
        ]);

        $result = $this->socialService->addComment(
            $userId, 
            $request->input('target_type'), 
            $request->input('target_id'), 
            $request->input('content'),
            $request->input('parent_id')
        );
        
        // Add user info to result
        $user = $request->user();
        if (isset($result['comment'])) {
            $result['comment']['user_name'] = $user->name;
            $result['comment']['user_photo'] = $user->avatar ?? null;
            // Add is_own flag for frontend
            $result['comment']['is_own'] = true;
        }

        if ($request->wantsJson()) {
            // Flatten the response or keep it structured?
            // Returning structure: { comment: {...}, comments_count: 123 }
            return $this->successResponse($result, 'Komentar berhasil dikirim.', 201);
        }

        return back()->with('success', 'Komentar terkirim!');
    }

    // Alias for API route
    public function storeComment(Request $request)
    {
        return $this->comment($request);
    }

    public function destroyComment(Request $request, string $id)
    {
        $user = $request->user();
        $userId = $user ? $user->id : $request->input('user_id');
        // Get role from user object if available, or request input
        $userRole = ($user && isset($user->role)) ? $user->role : ($request->input('user_role') ?? 'user');

        $deleted = $this->socialService->deleteComment($id, $userId, $userRole);

        if (!$deleted) {
            if ($request->wantsJson()) {
                return $this->errorResponse('Gagal Hapus: Komentar tidak ditemukan atau bukan milik Anda.', 403);
            }
            return back()->with('error', 'Gagal Hapus: Komentar tidak ditemukan atau bukan milik Anda.');
        }

        if ($request->wantsJson()) {
            return $this->successResponse(null, 'Komentar berhasil dihapus.');
        }
        return back()->with('success', 'Komentar dihapus.');
    }

    // Toggle Like
    public function toggleLike(Request $request): JsonResponse
    {
        $userId = $request->user()->id ?? $request->input('user_id');
        if (!$userId) return $this->errorResponse('Unauthorized', 401);

        $validated = $request->validate([
            'target_type' => 'required|in:curhat,community_post,comment',
            'target_id' => 'required|string',
        ]);

        $result = $this->socialService->toggleLike($userId, $validated['target_type'], $validated['target_id']);
        return $this->successResponse($result, 'Like status diperbarui.');
    }

    // Toggle Support
    public function toggleSupport(Request $request): JsonResponse
    {
        $userId = $request->user()->id ?? $request->input('user_id');
        if (!$userId) return $this->errorResponse('Unauthorized', 401);

        $validated = $request->validate([
            'target_type' => 'required|in:curhat,community_post,comment',
            'target_id' => 'required|string',
        ]);

        $result = $this->socialService->toggleSupport($userId, $validated['target_type'], $validated['target_id']);
        return $this->successResponse($result, 'Support status diperbarui.');
    }

    // Comments
    public function indexComments(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'target_type' => 'required|in:curhat,community_post',
            'target_id' => 'required|string',
            'limit' => 'nullable|integer|min:1|max:100',
            'sort' => 'nullable|in:popular,newest',
        ]);

        $limit = $validated['limit'] ?? 50;
        $sort = $validated['sort'] ?? 'popular';

        $comments = $this->socialService->getComments($validated['target_type'], $validated['target_id'], $limit, $sort);
        return $this->successResponse($comments);
    }
}
