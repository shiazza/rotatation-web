<?php

namespace App\Services;

use App\Services\FirebaseService;
use Illuminate\Support\Str;

class MoodService
{
    protected $firestore;

    public function __construct(FirebaseService $firebase)
    {
        $this->firestore = $firebase->getFirestore()->database();
    }

    public function getRecentMoods(string $userId, int $limit = 5)
    {
        try {
            // Ensure you have a composite index in Firestore for 'user_id' ASC and 'created_at' DESC
            // If getting timeout, you likely need to create this index in Firebase Console.
            // Temporarily disabling orderBy to restore functionality.
            $snapshot = $this->firestore->collection('moods')
                ->where('user_id', '=', $userId)
                // ->orderBy('created_at', 'DESC') 
                ->limit($limit)
                ->documents();

            $moods = [];
            foreach ($snapshot as $doc) {
                $data = $doc->data();
                $id = $doc->id();
                
                // Normalize for Mobile
                $data['mood'] = $data['mood'] ?? ($data['emotion'] ?? 'neutral');
                $data['note'] = $data['note'] ?? ($data['reason'] ?? '');
                
                $moods[] = array_merge(['id' => $id], $data);
            }
            
            // Manual Sort
            usort($moods, fn($a, $b) => $b['created_at'] <=> $a['created_at']);
            
            return $moods;
        } catch (\Exception $e) {
            return [];
        }
    }

    public function createMood(string $userId, array $data)
    {
        $uuid = Str::uuid()->toString();
        
        $moodData = [
            'id' => $uuid,
            'user_id' => $userId,
            'mood' => $data['mood'],
            'emotion' => $data['emotion'] ?? $data['mood'], // Legacy
            'intensity' => (int)$data['intensity'],
            'note' => $data['note'] ?? '',
            'reason' => $data['reason'] ?? ($data['note'] ?? ''), // Legacy
            'activities' => $data['activities'] ?? [],
            'tags' => $data['tags'] ?? ($data['activities'] ?? []),
            'date' => isset($data['date']) ? \Carbon\Carbon::parse($data['date'])->toIso8601String() : now()->toIso8601String(),
            'created_at' => now()->toIso8601String(),
        ];
        
        $this->firestore->collection('moods')->document($uuid)->set($moodData);
        return $moodData;
    }

    public function getMoodStats(string $userId, int $days = 30)
    {
        try {
            // Fix: cutoff should be ISO 8601 string if date is stored as string
            $cutoff = date('c', time() - ($days * 86400));
            
            $snapshot = $this->firestore->collection('moods')
                ->where('user_id', '=', $userId)
                ->where('date', '>=', $cutoff)
                ->documents();
                
            $moods = [];
            $totalIntensity = 0;
            $count = 0;
            $emotionCounts = [];
            $trend = [];

            foreach ($snapshot as $doc) {
                $data = $doc->data();
                $moods[] = $data;
                
                $intensity = $data['intensity'] ?? 0;
                $totalIntensity += $intensity;
                $count++;
                
                $emotion = $data['emotion'] ?? 'unknown';
                if (!isset($emotionCounts[$emotion])) $emotionCounts[$emotion] = 0;
                $emotionCounts[$emotion]++;
                
                // Trend (simplified by day)
                $dateVal = $data['date'];
                // Handle both timestamp and string
                if (is_numeric($dateVal)) {
                    $day = date('Y-m-d', $dateVal);
                } else {
                    $ts = strtotime($dateVal);
                    $day = ($ts !== false) ? date('Y-m-d', $ts) : date('Y-m-d'); // Fallback to today if parse fails
                }
                
                if (!isset($trend[$day])) $trend[$day] = [];
                $trend[$day][] = $intensity;
            }

            $mostFrequent = '';
            $maxCount = 0;
            foreach ($emotionCounts as $emotion => $c) {
                if ($c > $maxCount) {
                    $maxCount = $c;
                    $mostFrequent = $emotion;
                }
            }

            // Calculate average trend per day
            $finalTrend = [];
            foreach ($trend as $day => $intensities) {
                $finalTrend[$day] = count($intensities) > 0 ? array_sum($intensities) / count($intensities) : 0;
            }

            return [
                'total' => $count,
                'mostFrequent' => $mostFrequent,
                'averageIntensity' => $count > 0 ? $totalIntensity / $count : 0,
                'emotionBreakdown' => $emotionCounts,
                'trend' => $finalTrend
            ];
        } catch (\Exception $e) {
             return [
                'total' => 0,
                'mostFrequent' => '',
                'averageIntensity' => 0,
                'emotionBreakdown' => [],
                'trend' => []
            ];
        }
    }
}
