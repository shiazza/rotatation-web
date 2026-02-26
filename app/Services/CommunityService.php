<?php

namespace App\Services;

use App\Services\FirebaseService;
use Illuminate\Support\Str;

class CommunityService
{
    protected $firestore;

    public function __construct(FirebaseService $firebase)
    {
        $this->firestore = $firebase->getFirestore()->database();
    }

    public function createPost(string $userId, array $data)
    {
        $uuid = Str::uuid()->toString();
        
        $postData = [
            'id' => $uuid,
            'user_id' => $userId,
            'title' => $data['title'] ?? '',
            'content' => $data['content'] ?? '',
            'category_id' => $data['category_id'] ?? 1,
            'image_url' => $data['image_url'] ?? null,
            'likes_count' => 0,
            'supports_count' => 0,
            'comments_count' => 0,
            'created_at' => now()->toIso8601String(),
            'updated_at' => now()->toIso8601String(),
            // Store user info denormalized for speed
            'user_name' => $data['user_name'] ?? 'User',
            'user_avatar' => $data['user_avatar'] ?? null,
        ];
        
        // Merge with any other data but ensure defaults are respected if missing
        $finalData = array_merge($postData, array_diff_key($data, $postData));

        $this->firestore->collection('community_posts')->document($uuid)->set($finalData);
        
        // Return with user object structure for immediate mobile consumption
        $finalData['user'] = [
            'id' => $userId,
            'name' => $finalData['user_name'],
            'avatar' => $finalData['user_avatar']
        ];
        
        return $finalData;
    }

    // Comments are now handled by SocialService
    // getComments and createComment removed to prevent duplication

    public function getPost(string $id)
    {
        try {
            $doc = $this->firestore->collection('community_posts')->document($id)->snapshot();
            if (!$doc->exists()) {
                return null;
            }
            $data = $doc->data();
            $data['id'] = $doc->id();
            
            // Construct User Object for Mobile
            $data['user'] = [
                'id' => $data['user_id'] ?? '',
                'name' => $data['user_name'] ?? 'User',
                'avatar' => $data['user_avatar'] ?? null
            ];

            return $data;
        } catch (\Exception $e) {
            return null;
        }
    }


    public function getPosts(int $limit = 20, ?string $tag = null, ?string $userId = null, int $offset = 0)
    {
        try {
            $collection = $this->firestore->collection('community_posts');
            
            if ($tag) {
                $query = $collection; 
            } else {
                $query = $collection->orderBy('created_at', 'DESC')
                    ->limit($limit)
                    ->offset($offset);
            }

            $snapshot = $query->documents();
            $posts = [];
            
            // Get User Interactions for "is_liked" status
            $likedIds = [];
            $supportedIds = [];
            
            if ($userId) {
                // This is a bit expensive, but necessary for "is_liked" without subcollections
                // Optimization: Client side can track this, but server side is requested.
                // Better approach: Query interactions where user_id = $userId
                $interactions = $this->firestore->collection('interactions')
                    ->where('user_id', '=', $userId)
                    ->documents();
                
                foreach ($interactions as $doc) {
                    $data = $doc->data();
                    if (($data['type'] ?? '') === 'like') {
                        $likedIds[$data['target_id']] = true;
                    } elseif (($data['type'] ?? '') === 'support') {
                        $supportedIds[$data['target_id']] = true;
                    }
                }
            }

            foreach ($snapshot as $doc) {
                $data = $doc->data();
                $id = $doc->id();
                
                // Filter by tag in PHP if needed (safest for now)
                if ($tag && !in_array($tag, $data['tags'] ?? [])) {
                    continue;
                }

                // Calculate Relevance Score
                $likes = $data['likes_count'] ?? 0;
                $comments = $data['comments_count'] ?? 0;
                $supports = $data['supports_count'] ?? 0;
                
                // Simple algorithm: (Likes * 1) + (Comments * 2) + (Supports * 1.5)
                // Add recency factor? (timestamp / 100000)
                $score = ($likes * 1) + ($comments * 2) + ($supports * 1.5);
                
                // Add status for current user
                $data['is_liked'] = isset($likedIds[$id]);
                $data['is_supported'] = isset($supportedIds[$id]);
                $data['relevance_score'] = $score;

                // Construct User Object for Mobile
                $data['user'] = [
                    'id' => $data['user_id'] ?? '',
                    'name' => $data['user_name'] ?? 'User',
                    'avatar' => $data['user_avatar'] ?? null
                ];

                $posts[] = array_merge(['id' => $id], $data);
            }
            
            // Sort by Relevance Score (Descending) ONLY if tag is present (since main feed is time-based)
            if ($tag) {
                usort($posts, fn($a, $b) => $b['relevance_score'] <=> $a['relevance_score']);
                // Limit result
                return array_slice($posts, 0, $limit);
            }
            
            return $posts;

        } catch (\Exception $e) {
            return [];
        }
    }

    public function getTrendingTags(int $limit = 5)
    {
        try {
            // Fetch recent posts to aggregate tags
            // In a real production app with millions of posts, 
            // you'd use a dedicated 'tags' collection or aggregation pipeline
            $snapshot = $this->firestore->collection('community_posts')
                ->orderBy('created_at', 'DESC')
                ->limit(100)
                ->documents();

            $tagCounts = [];

            foreach ($snapshot as $doc) {
                $data = $doc->data();
                $tags = $data['tags'] ?? [];
                
                // If tags is a string (legacy), split it
                if (is_string($tags)) {
                    $tags = preg_split('/[\s,]+/', $tags, -1, PREG_SPLIT_NO_EMPTY);
                }

                foreach ($tags as $tag) {
                    $tag = trim($tag);
                    // Remove # if present
                    if (str_starts_with($tag, '#')) $tag = substr($tag, 1);
                    if (empty($tag)) continue;
                    
                    if (!isset($tagCounts[$tag])) {
                        $tagCounts[$tag] = 0;
                    }
                    $tagCounts[$tag]++;
                }
            }

            // Sort by count descending
            arsort($tagCounts);

            // Return top N
            return array_slice(array_keys($tagCounts), 0, $limit);

        } catch (\Exception $e) {
            return ['General', 'Help', 'Showcase']; // Fallback
        }
    }

    public function getUserPosts(string $userId, int $limit = 20)
    {
        try {
            $snapshot = $this->firestore->collection('community_posts')
                ->where('user_id', '=', $userId)
                ->limit($limit)
                ->documents();
                
            $posts = [];
            foreach ($snapshot as $doc) {
                $posts[] = array_merge(['id' => $doc->id()], $doc->data());
            }
            
            usort($posts, fn($a, $b) => $b['created_at'] <=> $a['created_at']);
            
            return $posts;
        } catch (\Exception $e) {
            return [];
        }
    }

    public function deletePost(string $id, string $userId, string $role = 'user')
    {
        try {
            $docRef = $this->firestore->collection('community_posts')->document($id);
            $doc = $docRef->snapshot();
            
            if (!$doc->exists()) return false;
            
            $data = $doc->data();
            // Check ownership or role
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
