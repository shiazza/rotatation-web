<?php

namespace App\Http\Controllers;

use App\Services\CommunityService;
use App\Services\SocialService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommunityController extends Controller
{
    protected $communityService;
    protected $socialService;

    public function __construct(CommunityService $communityService, SocialService $socialService)
    {
        $this->communityService = $communityService;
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

        $posts = $this->communityService->getPosts($limit, $tag, $userId, $offset);
            $trendingTags = $this->communityService->getTrendingTags(5);

            if ($request->wantsJson()) {
                // Return direct array of posts to match Mobile App expectation (List<dynamic>)
                // Trending tags can be fetched via separate endpoint if needed
                return $this->successResponse($posts);
            }

            // Transform posts for view
            $viewPosts = array_map(function($post) {
                return [
                    'id' => $post['id'],
                    'user' => $post['user_name'] ?? ('User ' . substr($post['user_id'] ?? 'Anon', 0, 4)),
                    'content' => $post['content'] ?? '',
                    'tags' => $post['tags'] ?? [],
                    'likes' => $post['likes_count'] ?? 0,
                    'comments' => $post['comments_count'] ?? 0,
                    'supports' => $post['supports_count'] ?? 0,
                    'created_at' => $post['created_at'] ?? time()
                ];
            }, $posts);

            if (empty($viewPosts)) {
                 $viewPosts = [
                    [
                        'id' => 'dummy',
                        'user' => 'Rotation Team',
                        'content' => 'Welcome to the Community Feed! Start sharing your thoughts and projects here.',
                        'tags' => ['Welcome', 'Intro'],
                        'likes' => 100,
                        'comments' => 5,
                        'created_at' => time()
                    ]
                ];
            }

            return view('people.feed', [
                'posts' => $viewPosts,
                'trendingTags' => $trendingTags
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Community Index Error: ' . $e->getMessage());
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
                'tags' => 'nullable|string', 
                'image' => 'nullable|image|max:2048',
                'title' => 'nullable|string|max:255', // Added for Mobile
                'category_id' => 'nullable|string', // Added for Mobile
            ]);

            // Add user info to stored data
            $validated['user_name'] = $user ? $user->name : ('User ' . substr($userId, 0, 4));
            $validated['user_avatar'] = $user ? ($user->avatar ?? null) : null;
            
            // Handle Tags
            if (!empty($validated['tags'])) {
                // Split by comma or space, trim, and filter empty
                $tags = preg_split('/[\s,]+/', $validated['tags'], -1, PREG_SPLIT_NO_EMPTY);
                $validated['tags'] = array_map(function($tag) {
                    return str_starts_with($tag, '#') ? substr($tag, 1) : $tag;
                }, $tags);
            } else {
                $validated['tags'] = [];
            }

            // Handle Image Upload (Simplified for now - assumes Firebase Storage or Local)
            if ($request->hasFile('image')) {
                // Implementation for image upload would go here
                // For now, let's just return a placeholder or handle if storage is set up
                // $path = $request->file('image')->store('community_images');
                // $validated['image_url'] = Storage::url($path);
            }

            $post = $this->communityService->createPost($userId, $validated);

            if ($request->wantsJson()) {
                return $this->successResponse($post, 'Post berhasil dibuat.', 201);
            }

            return redirect()->back()->with('success', 'Post shared successfully!');
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Community Store Error: ' . $e->getMessage());
            if ($request->wantsJson()) {
                return $this->errorResponse('Internal Server Error: ' . $e->getMessage(), 500);
            }
            throw $e;
        }
    }

    public function show(Request $request, string $id)
    {
        $post = $this->communityService->getPost($id);
        
        if (!$post) {
            if ($request->wantsJson()) {
                return $this->errorResponse('Postingan tidak ditemukan.', 404);
            }
            abort(404);
        }

        $userId = $request->user()->id;
        $sort = $request->input('sort', 'popular');
        $comments = $this->socialService->getComments('community_post', $id, 50, $sort);
        $isLiked = $this->socialService->hasLiked($userId, 'community_post', $id);
        $isSupported = $this->socialService->hasSupported($userId, 'community_post', $id);
        
        if ($request->wantsJson()) {
            return $this->successResponse([
                'post' => $post,
                'comments' => $comments,
                'isLiked' => $isLiked,
                'isSupported' => $isSupported
            ]);
        }
        
        // Transform for view
        $viewPost = [
            'id' => $post['id'],
            'user' => $post['user_name'] ?? ('User ' . substr($post['user_id'] ?? 'Anon', 0, 4)),
            'content' => $post['content'] ?? '',
            'tags' => $post['tags'] ?? [],
            'image_url' => $post['image_url'] ?? null,
            'likes' => $post['likes_count'] ?? 0,
            'comments' => $post['comments_count'] ?? 0,
            'supports' => $post['supports_count'] ?? 0,
            'created_at' => $post['created_at'] ?? time()
        ];
        
        return view('people.show', [
            'post' => $viewPost,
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
        
        $deleted = $this->communityService->deletePost($id, $userId, $userRole);
        
        if (!$deleted) {
            if ($request->wantsJson()) {
                return $this->errorResponse('Gagal Hapus: Postingan tidak ditemukan atau bukan milik Anda.', 403);
            }
            return redirect()->back()->with('error', 'Gagal Hapus: Postingan tidak ditemukan atau bukan milik Anda.');
        }
        
        if ($request->wantsJson()) {
            return $this->successResponse(null, 'Postingan berhasil dihapus.');
        }
        return redirect()->route('community-feed')->with('success', 'Post deleted successfully');
    }
}
