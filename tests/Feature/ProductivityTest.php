<?php

namespace Tests\Feature;

use App\Services\FirebaseService;
use App\Services\ProductivityService;
use Google\Cloud\Firestore\CollectionReference;
use Google\Cloud\Firestore\DocumentSnapshot;
use Google\Cloud\Firestore\FirestoreClient;
use Google\Cloud\Firestore\Query;
use Mockery;
use Tests\TestCase;

class ProductivityTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_calculate_summary_returns_correct_totals()
    {
        // 1. Arrange
        $userId = 'user-123';
        
        // Mock Data Records
        $record1Data = [
            'user_id' => $userId,
            'metadata' => ['nominal' => 50000, 'is_urgent' => true] // Finance + Urgent
        ];
        $record2Data = [
            'user_id' => $userId,
            'metadata' => ['nominal' => 25000, 'priority' => 'urgent'] // Finance + Urgent
        ];
        $record3Data = [
            'user_id' => $userId,
            'metadata' => ['nominal' => 10000] // Finance only
        ];
        $record4Data = [
            'user_id' => $userId,
            'metadata' => ['is_urgent' => false] // Neither
        ];

        // Create Mocks for Firestore Documents
        $doc1 = Mockery::mock(DocumentSnapshot::class);
        $doc1->shouldReceive('data')->andReturn($record1Data);
        
        $doc2 = Mockery::mock(DocumentSnapshot::class);
        $doc2->shouldReceive('data')->andReturn($record2Data);
        
        $doc3 = Mockery::mock(DocumentSnapshot::class);
        $doc3->shouldReceive('data')->andReturn($record3Data);
        
        $doc4 = Mockery::mock(DocumentSnapshot::class);
        $doc4->shouldReceive('data')->andReturn($record4Data);

        // Mock Query Results (Snapshot)
        // In Google Cloud Firestore, ->documents() returns an iterator (usually the Query itself or a Generator)
        // Here we can return an array for simplicity if the service iterates it directly, 
        // but the service uses foreach($snapshot as $doc), so array works fine.
        $documents = [$doc1, $doc2, $doc3, $doc4];

        // Mock Firestore Chain
        $queryMock = Mockery::mock(Query::class);
        $queryMock->shouldReceive('documents')->once()->andReturn($documents);

        $collectionMock = Mockery::mock(CollectionReference::class);
        $collectionMock->shouldReceive('where')
            ->with('user_id', '=', $userId)
            ->once()
            ->andReturn($queryMock);

        $firestoreMock = Mockery::mock(FirestoreClient::class);
        $firestoreMock->shouldReceive('collection')
            ->with('daily_records_child')
            ->once()
            ->andReturn($collectionMock);

        $firebaseServiceMock = Mockery::mock(FirebaseService::class);
        $firebaseServiceMock->shouldReceive('getFirestore->database')
            ->once()
            ->andReturn($firestoreMock);

        // 2. Act
        $service = new ProductivityService($firebaseServiceMock);
        $summary = $service->calculateSummary($userId);

        // 3. Assert
        // Total Finance: 50000 + 25000 + 10000 = 85000
        $this->assertEquals(85000, $summary['total_finance']);
        
        // Urgent Tasks: Record 1 (is_urgent=true) + Record 2 (priority='urgent') = 2
        $this->assertEquals(2, $summary['urgent_tasks']);
    }

    public function test_calculate_summary_handles_empty_records()
    {
        // 1. Arrange
        $userId = 'user-empty';
        
        $queryMock = Mockery::mock(Query::class);
        $queryMock->shouldReceive('documents')->once()->andReturn([]); // Empty array

        $collectionMock = Mockery::mock(CollectionReference::class);
        $collectionMock->shouldReceive('where')
            ->with('user_id', '=', $userId)
            ->once()
            ->andReturn($queryMock);

        $firestoreMock = Mockery::mock(FirestoreClient::class);
        $firestoreMock->shouldReceive('collection')
            ->with('daily_records_child')
            ->once()
            ->andReturn($collectionMock);

        $firebaseServiceMock = Mockery::mock(FirebaseService::class);
        $firebaseServiceMock->shouldReceive('getFirestore->database')
            ->once()
            ->andReturn($firestoreMock);

        // 2. Act
        $service = new ProductivityService($firebaseServiceMock);
        $summary = $service->calculateSummary($userId);

        // 3. Assert
        $this->assertEquals(0, $summary['total_finance']);
        $this->assertEquals(0, $summary['urgent_tasks']);
    }
}
