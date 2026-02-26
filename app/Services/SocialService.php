<?php

namespace App\Services;

use Kreait\Firebase\Exception\FirebaseException;
use App\Services\FirebaseService;
use Google\Cloud\Firestore\FieldValue;
use Illuminate\Support\Str;

class SocialService
{
    protected $firestore;
    protected $userService;

    public function __construct(FirebaseService $firebase, UserService $userService)
    {
        $this->firestore = $firebase->getFirestore()->database();
        $this->userService = $userService;
    }

    // Like System (Polymorphic)
    public function toggleLike(string $userId, string $targetType, string $targetId)
    {
        try {
            // Check if already liked
            $interactionsRef = $this->firestore->collection('interactions');
            $query = $interactionsRef
                ->where('user_id', '=', $userId)
                ->where('target_type', '=', $targetType)
                ->where('target_id', '=', $targetId)
                ->where('type', '=', 'like')
                ->limit(1);
            
            $snapshot = $query->documents();
            $docs = $snapshot->rows();
            
            $newStatus = false;

            if (!empty($docs)) {
                // Unlike
                foreach ($docs as $doc) {
                    $doc->reference()->delete();
                }
                $newStatus = false;
                $increment = -1;
            } else {
                // Like
                $uuid = Str::uuid()->toString();
                $interactionsRef->document($uuid)->set([
                    'user_id' => $userId,
                    'target_type' => $targetType,
                    'target_id' => $targetId,
                    'type' => 'like',
                    'created_at' => time()
                ]);
                $newStatus = true;
                $increment = 1;
            }

            // Update count and get new value
            $newCount = $this->updateLikeCount($targetType, $targetId, $increment);

            return [
                'status' => 'success',
                'liked' => $newStatus,
                'likes_count' => $newCount
            ];

        } catch (\Exception $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    protected function updateLikeCount(string $targetType, string $targetId, int $increment)
    {
        $collectionMap = [
            'curhat' => 'curhats',
            'community_post' => 'community_posts',
            'comment' => 'comments',
        ];

        if (!isset($collectionMap[$targetType])) return 0;

        $collection = $collectionMap[$targetType];
        $docRef = $this->firestore->collection($collection)->document($targetId);
        
        try {
            // Update the count
            $docRef->update([
                ['path' => 'likes_count', 'value' => \Google\Cloud\Firestore\FieldValue::increment($increment)]
            ]);

            // Fetch the updated document to return the exact new count
            $updatedDoc = $docRef->snapshot();
            if ($updatedDoc->exists()) {
                return $updatedDoc->data()['likes_count'] ?? 0;
            }
            return 0;
        } catch (\Exception $e) {
            return 0;
        }
    }

    // Comments
    public function addComment(string $userId, string $targetType, string $targetId, string $content, ?string $parentId = null)
    {
        $uuid = Str::uuid()->toString();
        $data = [
            'id' => $uuid, // Ensure ID is in data for easier response
            'user_id' => $userId,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'content' => $content,
            'parent_id' => $parentId,
            'created_at' => date('c'), // ISO 8601 for Dart
            'likes_count' => 0
        ];
        
        $this->firestore->collection('comments')->document($uuid)->set($data);
        
        // Increment comment count on target and get new count
        $newCount = $this->updateCommentCount($targetType, $targetId, 1);
        
        return [
            'comment' => $data,
            'comments_count' => $newCount
        ];
    }

    protected function updateCommentCount(string $targetType, string $targetId, int $increment)
    {
        $collectionMap = [
            'curhat' => 'curhats',
            'community_post' => 'community_posts',
            'comment' => 'comments', // Nested comments? Not usually counted on top level but on parent comment
        ];

        if (!isset($collectionMap[$targetType])) return 0;

        $collection = $collectionMap[$targetType];
        $docRef = $this->firestore->collection($collection)->document($targetId);
        
        try {
            $docRef->update([
                ['path' => 'comments_count', 'value' => \Google\Cloud\Firestore\FieldValue::increment($increment)]
            ]);
            
            // Fetch updated
            $updatedDoc = $docRef->snapshot();
            if ($updatedDoc->exists()) {
                return $updatedDoc->data()['comments_count'] ?? 0;
            }
            return 0;
        } catch (\Exception $e) {
            return 0;
        }
    }

    // Support System (Similar to Like but different type)
    public function toggleSupport(string $userId, string $targetType, string $targetId)
    {
        try {
            // Check if already supported
            $interactionsRef = $this->firestore->collection('interactions');
            $query = $interactionsRef
                ->where('user_id', '=', $userId)
                ->where('target_type', '=', $targetType)
                ->where('target_id', '=', $targetId)
                ->where('type', '=', 'support')
                ->limit(1);
            
            $snapshot = $query->documents();
            
            // Check if not empty
            $exists = false;
            $docId = null;
            $rows = $snapshot->rows();
            
            if (!empty($rows)) {
                $doc = $rows[0];
                $exists = true;
                $docId = $doc->id();
            }
            
            $newStatus = false;

            if ($exists) {
                // Unsupport
                $interactionsRef->document($docId)->delete();
                $increment = -1;
                $newStatus = false;
            } else {
                // Support
                $uuid = Str::uuid()->toString();
                $interactionsRef->document($uuid)->set([
                    'user_id' => $userId,
                    'target_type' => $targetType,
                    'target_id' => $targetId,
                    'type' => 'support',
                    'created_at' => time()
                ]);
                $increment = 1;
                $newStatus = true;
            }

            $newCount = $this->updateSupportCount($targetType, $targetId, $increment);
            
            return [
                'status' => 'success',
                'supported' => $newStatus,
                'supports_count' => $newCount
            ];

        } catch (\Exception $e) {
            return ['status' => 'error', 'message' => $e->getMessage()];
        }
    }

    protected function updateSupportCount(string $targetType, string $targetId, int $increment)
    {
        $collectionMap = [
            'curhat' => 'curhats',
            'community_post' => 'community_posts',
            'comment' => 'comments',
        ];

        if (!isset($collectionMap[$targetType])) return 0;

        $collection = $collectionMap[$targetType];
        $docRef = $this->firestore->collection($collection)->document($targetId);
        
        try {
            $docRef->update([
                ['path' => 'supports_count', 'value' => \Google\Cloud\Firestore\FieldValue::increment($increment)]
            ]);
            
            $updatedDoc = $docRef->snapshot();
            if ($updatedDoc->exists()) {
                return $updatedDoc->data()['supports_count'] ?? 0;
            }
            return 0;
        } catch (\Exception $e) {
            return 0;
        }
    }

    public function hasLiked(string $userId, string $targetType, string $targetId): bool
    {
        try {
            $interactionsRef = $this->firestore->collection('interactions');
            $query = $interactionsRef
                ->where('user_id', '=', $userId)
                ->where('target_type', '=', $targetType)
                ->where('target_id', '=', $targetId)
                ->where('type', '=', 'like')
                ->limit(1);
            
            $snapshot = $query->documents();
            return !$snapshot->isEmpty();
        } catch (\Exception $e) {
            return false;
        }
    }

    public function hasSupported(string $userId, string $targetType, string $targetId): bool
    {
        try {
            $interactionsRef = $this->firestore->collection('interactions');
            $query = $interactionsRef
                ->where('user_id', '=', $userId)
                ->where('target_type', '=', $targetType)
                ->where('target_id', '=', $targetId)
                ->where('type', '=', 'support')
                ->limit(1);
            
            $snapshot = $query->documents();
            return !$snapshot->isEmpty();
        } catch (\Exception $e) {
            return false;
        }
    }

    public function getComments(string $targetType, string $targetId, int $limit = 50, string $sortBy = 'popular')
    {
        try {
            $snapshot = $this->firestore->collection('comments')
                ->where('target_type', '=', $targetType)
                ->where('target_id', '=', $targetId)
                ->limit($limit)
                ->documents();
                
            $comments = [];
            $userIds = [];
            foreach ($snapshot as $doc) {
                $data = $doc->data();
                if (isset($data['user_id'])) {
                    $userIds[] = $data['user_id'];
                }
                $comments[] = array_merge(['id' => $doc->id()], $data);
            }
            
            $currentUserId = auth()->id();

            // Sort
            usort($comments, function($a, $b) use ($sortBy, $currentUserId) {
                // Pin own comments to top
                $aIsOwn = ($a['user_id'] ?? '') === $currentUserId;
                $bIsOwn = ($b['user_id'] ?? '') === $currentUserId;
                
                if ($aIsOwn && !$bIsOwn) return -1;
                if (!$aIsOwn && $bIsOwn) return 1;

                if ($sortBy === 'popular') {
                    // Popular: Likes DESC, then CreatedAt DESC
                    $likesA = $a['likes_count'] ?? 0;
                    $likesB = $b['likes_count'] ?? 0;
                    if ($likesA !== $likesB) {
                        return $likesB <=> $likesA;
                    }
                }
                
                // Default / Fallback: Newest
                return $b['created_at'] <=> $a['created_at'];
            });

            if (empty($comments)) return [];

            // Fetch Users
            $users = [];
            if (!empty($userIds)) {
                 $users = $this->userService->getUsers(array_unique($userIds));
            }

            // Attach User Data
            foreach ($comments as &$comment) {
                if (isset($comment['user_id']) && isset($users[$comment['user_id']])) {
                    $user = $users[$comment['user_id']];
                    $comment['user_name'] = $user['name'] ?? 'Unknown User';
                    $comment['user_photo'] = $user['photo'] ?? null;
                } else {
                    $comment['user_name'] = 'Unknown User';
                    $comment['user_photo'] = null;
                }
            }
            
            // Build Tree
            return $this->buildCommentTree($comments);
        } catch (\Exception $e) {
            // Log error or return empty to prevent crash
            return [];
        }
    }

    public function buildCommentTree(array $comments, ?string $parentId = null)
    {
        $branch = [];
        foreach ($comments as $comment) {
            // Check if parent_id matches (handling null for root)
            $commentParentId = $comment['parent_id'] ?? null;
            
            if ($commentParentId == $parentId) {
                $children = $this->buildCommentTree($comments, $comment['id']);
                if ($children) {
                    $comment['replies'] = $children;
                }
                $branch[] = $comment;
            }
        }
        return $branch;
    }

    public function deleteComment(string $id, string $userId, string $role = 'user')
    {
        try {
            $docRef = $this->firestore->collection('comments')->document($id);
            $snapshot = $docRef->snapshot();
            
            if (!$snapshot->exists()) return false;
            
            $data = $snapshot->data();
            
            // Allow owner or admin/moderator
            if (($data['user_id'] ?? '') !== $userId && !in_array($role, ['admin', 'moderator'])) {
                return false; // Unauthorized
            }
            
            // Decrement comment count on target
            $targetType = $data['target_type'] ?? null;
            $targetId = $data['target_id'] ?? null;
            
            if ($targetType && $targetId) {
                $this->updateCommentCount($targetType, $targetId, -1);
            }

            $docRef->delete();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
}
