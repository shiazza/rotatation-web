<?php

namespace App\Services;

use Kreait\Firebase\Exception\FirebaseException;
use Illuminate\Support\Str;

class MentalHealthService
{
    protected $firestore;

    public function __construct(FirebaseService $firebase)
    {
        $this->firestore = $firebase->getFirestore()->database();
    }

    public function createCurhat(string $userId, array $data)
    {
        $uuid = Str::uuid()->toString();
        
        // Ensure booleans are true/false, not 1/0, if stored as boolean in Firestore (or keep as is if preferred)
        // Mobile sends 1/0, Laravel validation passes, but let's ensure type consistency
        $isAnonymous = isset($data['is_anonymous']) ? (bool)$data['is_anonymous'] : false;
        $allowComments = isset($data['allow_comments']) ? (bool)$data['allow_comments'] : true;

        $curhatData = [
            'id' => $uuid, // Include ID in the data explicitly
            'user_id' => $userId,
            'content' => $data['content'],
            'is_anonymous' => $isAnonymous,
            'allow_comments' => $allowComments,
            'created_at' => now()->toIso8601String(),
            'updated_at' => now()->toIso8601String(),
            'likes_count' => 0,
            'supports_count' => 0,
            'comments_count' => 0,
            'mood_id' => $data['mood_id'] ?? null,
            'category_id' => $data['category_id'] ?? null,
            // Keep legacy fields populated if possible/needed
            'category' => $data['category'] ?? (($data['category_id'] ?? null) ? 'Category' : 'General'),
            'mood' => $data['mood'] ?? null,
            'user_name' => $data['user_name'] ?? 'User',
            'user_avatar' => $data['user_avatar'] ?? null,
        ];
        
        $this->firestore->collection('curhats')->document($uuid)->set($curhatData);
        
        // Add User Object for Mobile
        $curhatData['user'] = [
            'id' => $userId,
            'name' => $isAnonymous ? 'Anonymous' : ($curhatData['user_name'] ?? 'User'),
            'avatar' => $isAnonymous ? null : ($curhatData['user_avatar'] ?? null)
        ];
        
        return $curhatData;
    }

    public function getCurhats(int $limit = 20, ?string $tag = null, ?string $userId = null, int $offset = 0)
    {
        try {
            $collection = $this->firestore->collection('curhats');
            
            if ($tag) {
                // Fetch all to filter by content/tag in PHP
                // Limit to prevent overflow, but enough to find tags
                $query = $collection->limit(100); 
            } else {
                // Use default sorting (created_at DESC) for standard feed
                $query = $collection->orderBy('created_at', 'DESC')
                    ->limit($limit)
                    ->offset($offset);
            }

            $snapshot = $query->documents();
            $curhats = [];
            
            // Get User Interactions for "is_supported" status
            $supportedIds = [];
            $likedIds = []; // Some might use like?
            
            if ($userId) {
                $interactions = $this->firestore->collection('interactions')
                    ->where('user_id', '=', $userId)
                    ->documents();
                
                foreach ($interactions as $doc) {
                    $data = $doc->data();
                    if (!isset($data['target_id'])) continue;
                    
                    if (($data['type'] ?? '') === 'support') {
                        $supportedIds[$data['target_id']] = true;
                    } elseif (($data['type'] ?? '') === 'like') {
                        $likedIds[$data['target_id']] = true;
                    }
                }
            }

            foreach ($snapshot as $doc) {
                $data = $doc->data();
                $id = $doc->id();
                
                // Filter by tag in PHP
                // Check if tag is in content (e.g. #sad) or category
                if ($tag) {
                    $found = false;
                    // Check explicit tags if they exist
                    if (isset($data['tags']) && is_array($data['tags']) && in_array($tag, $data['tags'])) {
                        $found = true;
                    }
                    // Check content for hashtag
                    elseif (str_contains(strtolower($data['content'] ?? ''), '#' . strtolower($tag))) {
                        $found = true;
                    }
                    // Check category
                    elseif (strtolower($data['category'] ?? '') === strtolower($tag)) {
                        $found = true;
                    }
                    
                    if (!$found) continue;
                }

                // Calculate Relevance Score
                $supports = (int)($data['supports_count'] ?? 0);
                $comments = (int)($data['comments_count'] ?? 0);
                
                // Relevance for Curhat: Supports matter most
                $score = ($supports * 2) + ($comments * 1);
                
                // Add status for current user
                $data['is_supported'] = isset($supportedIds[$id]);
                $data['is_liked'] = isset($likedIds[$id]); // Just in case
                $data['relevance_score'] = $score;

                // Add User Object for Mobile
                $isAnonymous = isset($data['is_anonymous']) ? (bool)$data['is_anonymous'] : false;
                $data['user'] = [
                    'id' => $data['user_id'] ?? '',
                    'name' => $isAnonymous ? 'Anonymous' : ($data['user_name'] ?? 'User'),
                    'avatar' => $isAnonymous ? null : ($data['user_avatar'] ?? null)
                ];

                $curhats[] = array_merge(['id' => $id], $data);
            }
            
            // Sort by Relevance Score (Descending) if tag or relevance requested
            // Only sort if we haven't already sorted by created_at in the query (which we did for standard feed)
            if ($tag) {
                 usort($curhats, fn($a, $b) => $b['relevance_score'] <=> $a['relevance_score']);
            }
            
            // Limit result (if filtered in PHP)
            if ($tag) {
                return array_slice($curhats, 0, $limit);
            }

            return $curhats;

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('MentalHealthService Error: ' . $e->getMessage());
            \Illuminate\Support\Facades\Log::error($e->getTraceAsString());
            return [];
        }
    }

    public function getUserCurhats(string $userId, int $limit = 20)
    {
        $snapshot = $this->firestore->collection('curhats')
            ->where('user_id', '=', $userId)
            // ->orderBy('created_at', 'DESC') // Wait for index
            ->limit($limit)
            ->documents();
            
        $curhats = [];
        foreach ($snapshot as $doc) {
            $curhats[] = array_merge(['id' => $doc->id()], $doc->data());
        }
        
        // Manual Sort (Fallback)
        usort($curhats, fn($a, $b) => $b['created_at'] <=> $a['created_at']);
        
        return $curhats;
    }

    public function getCurhat(string $id)
    {
        try {
            $doc = $this->firestore->collection('curhats')->document($id)->snapshot();
            
            if (!$doc->exists()) {
                return null;
            }
            
            $data = $doc->data();
            $data['id'] = $doc->id();
            
            // Add User Object for Mobile
            $isAnonymous = isset($data['is_anonymous']) ? (bool)$data['is_anonymous'] : false;
            $data['user'] = [
                'id' => $data['user_id'] ?? '',
                'name' => $isAnonymous ? 'Anonymous' : ($data['user_name'] ?? 'User'),
                'avatar' => $isAnonymous ? null : ($data['user_avatar'] ?? null)
            ];

            return $data;
        } catch (\Exception $e) {
            // Handle invalid ID or firestore error
            return null;
        }
    }

    public function deleteCurhat(string $id, string $userId, string $role = 'user')
    {
        try {
            $docRef = $this->firestore->collection('curhats')->document($id);
            $doc = $docRef->snapshot();
            
            if (!$doc->exists()) return false;
            
            $data = $doc->data();
            // Allow owner or admin/moderator
            if (($data['user_id'] ?? '') !== $userId && !in_array($role, ['admin', 'moderator'])) {
                return false; // Unauthorized
            }
            
            $docRef->delete();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
}
