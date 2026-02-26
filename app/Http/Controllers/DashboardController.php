<?php

namespace App\Http\Controllers;

use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use App\Services\ProductivityService;
use App\Services\MoodService;
use App\Services\CommunityService;

class DashboardController extends Controller
{
    protected $productivityService;
    protected $moodService;
    protected $communityService;

    public function __construct(
        ProductivityService $productivityService,
        MoodService $moodService,
        CommunityService $communityService
    ) {
        $this->productivityService = $productivityService;
        $this->moodService = $moodService;
        $this->communityService = $communityService;
    }

    public function index(): View
    {
        $userId = Auth::id(); // Get current user ID (Firebase UUID)
        
        \Illuminate\Support\Facades\Log::info("Dashboard: Start for user $userId");

        // 1. Productivity Stats
        try {
            $records = $this->productivityService->getUserRecords($userId);
            \Illuminate\Support\Facades\Log::info("Dashboard: Records fetched count: " . count($records));
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Dashboard: Productivity Error: " . $e->getMessage());
            $records = [];
        }
        
        $todayTasks = 0;
        $balance = 0;
        $urgentTasks = [];
        $today = date('Y-m-d');
        
        foreach ($records as $record) {
            // Count pending tasks
            if (($record['status'] ?? 'pending') === 'pending') {
                $todayTasks++;
                
                // Urgent Check (if due date exists and is close)
                if (isset($record['metadata']['due_date'])) {
                    $dueDate = $record['metadata']['due_date'];
                    // Simple string comparison for MVP YYYY-MM-DD
                    if ($dueDate >= $today && $dueDate <= date('Y-m-d', strtotime('+2 days'))) {
                        $urgentTasks[] = [
                            'title' => $record['content'],
                            'deadline' => $dueDate === $today ? 'Hari ini' : 'Besok',
                            'color' => 'red'
                        ];
                    }
                }
            }
            
            // Finance Calculation (simple logic: if metadata has amount)
            if (isset($record['metadata']['amount'])) {
                 $amount = (int) $record['metadata']['amount'];
                 $type = $record['metadata']['type'] ?? 'expense';
                 if ($type === 'income') {
                     $balance += $amount;
                 } else {
                     $balance -= $amount;
                 }
            }
        }
        
        // Limit urgent tasks
        $urgentTasks = array_slice($urgentTasks, 0, 3);

        // 2. Mood Today
        try {
            $recentMoods = $this->moodService->getRecentMoods($userId, 1);
            $moodToday = $recentMoods[0] ?? null;
            \Illuminate\Support\Facades\Log::info("Dashboard: Mood fetched");
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Dashboard: Mood Error: " . $e->getMessage());
            $moodToday = null;
        }

        // 3. Recent Activity (Community)
        // For now, show recent community posts as "activity"
        try {
            $recentPosts = $this->communityService->getPosts(3);
            \Illuminate\Support\Facades\Log::info("Dashboard: Posts fetched");
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Dashboard: Community Error: " . $e->getMessage());
            $recentPosts = [];
        }

        $recentActivities = [];
        
        foreach ($recentPosts as $post) {
            $recentActivities[] = [
                'user' => $post['user_name'] ?? 'User', // Fallback if user_name missing
                'action' => 'memposting di community',
                'type' => 'post',
                'time' => $post['created_at'] // Should be formatted in view
            ];
        }

        // Pass real data
        $data = [
            'todayTasks' => $todayTasks,
            'balance' => number_format($balance, 0, ',', '.'),
            'urgentTasks' => $urgentTasks, // Now populated from DB
            'recentActivities' => $recentActivities,
            'moodToday' => $moodToday
        ];
        
        \Illuminate\Support\Facades\Log::info("Dashboard: Render View");

        return view('dashboard.index', $data);
    }
}