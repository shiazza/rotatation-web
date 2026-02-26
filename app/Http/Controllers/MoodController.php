<?php

namespace App\Http\Controllers;

use App\Services\MoodService;
use App\Services\MentalHealthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MoodController extends Controller
{
    protected $moodService;
    protected $mentalHealthService;

    public function __construct(MoodService $moodService, MentalHealthService $mentalHealthService)
    {
        $this->moodService = $moodService;
        $this->mentalHealthService = $mentalHealthService;
    }

    // View: Mood & Curhat Hub
    public function index(Request $request)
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

            // Get Recent Moods for Timeline
            $recentMoods = $this->moodService->getRecentMoods($userId, 20);
            
            if ($request->wantsJson()) {
                return $this->successResponse($recentMoods);
            }

            // Get Curhats (Public Feed)
            $curhats = $this->mentalHealthService->getCurhats();
    
            // Transform moods for view (emojis)
            $moodEmojis = [
                'happy' => '😊', 'sad' => '😢', 'angry' => '😠', 
                'anxious' => '😰', 'calm' => '😌', 'excited' => '🤩', 'neutral' => '😐', 'tired' => '😴'
            ];
    
            $timeline = array_map(function($m) use ($moodEmojis) {
                $emotion = $m['mood'] ?? ($m['emotion'] ?? 'neutral');
                return [
                    'emoji' => $moodEmojis[$emotion] ?? '😐',
                    'date' => \Carbon\Carbon::parse($m['date'])->format('d/m'),
                    'intensity' => $m['intensity'] ?? 3
                ];
            }, $recentMoods);
    
            return view('mood.index', [
                'timeline' => $timeline,
                'curhats' => $curhats
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Mood Index Error: ' . $e->getMessage());
            if ($request->wantsJson()) {
                return response()->json(['message' => 'Internal Server Error'], 500);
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
                'mood' => 'required|in:happy,sad,angry,anxious,calm,excited,neutral,tired',
                'emotion' => 'nullable|in:happy,sad,angry,anxious,calm,excited,neutral,tired', // Legacy support
                'intensity' => 'nullable|integer|between:1,5',
                'note' => 'nullable|string|max:500',
                'reason' => 'nullable|string|max:500', // Legacy support
                'date' => 'nullable|date',
                'activities' => 'nullable|array',
                'tags' => 'nullable|array' // Added for Mobile compatibility
            ]);

            // Normalize data
            if (empty($validated['mood']) && !empty($validated['emotion'])) {
                $validated['mood'] = $validated['emotion'];
            }
            if (empty($validated['note']) && !empty($validated['reason'])) {
                $validated['note'] = $validated['reason'];
            }
            // Merge tags into activities if activities is empty, for backward compatibility
            if (empty($validated['activities']) && !empty($validated['tags'])) {
                $validated['activities'] = $validated['tags'];
            }
            // Ensure tags is present for Mobile
            if (empty($validated['tags']) && !empty($validated['activities'])) {
                $validated['tags'] = $validated['activities'];
            }

            $mood = $this->moodService->createMood($userId, $validated);
            
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Mood berhasil dicatat.',
                    'data' => $mood
                ], 201);
            }
            return redirect()->back()->with('success', 'Mood tracked!');
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Mood Store Error: ' . $e->getMessage());
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Internal Server Error: ' . $e->getMessage()
                ], 500);
            }
            throw $e;
        }
    }

    public function getStats(Request $request): JsonResponse
    {
        $userId = $request->user()->id ?? $request->input('user_id');
        if (!$userId) return $this->errorResponse('Unauthorized', 401);

        $days = $request->input('days', 30);
        $stats = $this->moodService->getMoodStats($userId, (int)$days);
        
        return $this->successResponse($stats);
    }
}
