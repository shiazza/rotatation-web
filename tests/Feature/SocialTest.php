<?php

namespace Tests\Feature;

use App\Services\FirebaseService;
use App\Services\SocialService;
use Google\Cloud\Firestore\FirestoreClient;
use Mockery;
use Tests\TestCase;

class SocialTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_build_comment_tree_creates_nested_structure()
    {
        // 1. Arrange
        // Flat array of comments (simulating Firestore results)
        $comments = [
            [
                'id' => 'comment-1',
                'content' => 'Root Comment 1',
                'parent_id' => null
            ],
            [
                'id' => 'comment-2',
                'content' => 'Reply to Comment 1',
                'parent_id' => 'comment-1'
            ],
            [
                'id' => 'comment-3',
                'content' => 'Root Comment 2',
                'parent_id' => null
            ],
            [
                'id' => 'comment-4',
                'content' => 'Reply to Reply (Level 3)',
                'parent_id' => 'comment-2'
            ]
        ];

        // Mock Service (Constructor requires FirebaseService, so we mock it)
        $firestoreMock = Mockery::mock(FirestoreClient::class);
        
        $firebaseMock = Mockery::mock(FirebaseService::class);
        $firebaseMock->shouldReceive('getFirestore->database')->andReturn($firestoreMock);

        $service = new SocialService($firebaseMock);

        // 2. Act
        $tree = $service->buildCommentTree($comments);

        // 3. Assert
        // Should have 2 root comments
        $this->assertCount(2, $tree);

        // Check Structure of Comment 1
        $root1 = collect($tree)->firstWhere('id', 'comment-1');
        $this->assertNotNull($root1);
        $this->assertArrayHasKey('replies', $root1);
        $this->assertCount(1, $root1['replies']);

        // Check Reply to Comment 1
        $reply1 = $root1['replies'][0];
        $this->assertEquals('comment-2', $reply1['id']);
        $this->assertArrayHasKey('replies', $reply1);
        
        // Check Reply to Reply (Level 3)
        $reply2 = $reply1['replies'][0];
        $this->assertEquals('comment-4', $reply2['id']);

        // Check Comment 2 (should have no replies)
        $root2 = collect($tree)->firstWhere('id', 'comment-3');
        $this->assertNotNull($root2);
        // 'replies' key might not exist or be empty depending on implementation
        // Our implementation only adds 'replies' key if children exist
        $this->assertArrayNotHasKey('replies', $root2);
    }
}
