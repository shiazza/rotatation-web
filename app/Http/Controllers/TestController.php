<?php
// filepath: app/Http/Controllers/TestController.php

namespace App\Http\Controllers;

use Kreait\Firebase\Factory;
use Exception;

class TestController extends Controller
{
    public function index()
    {
        return view('test.index');
    }

    public function testConnection()
    {
        try {
            // Initialize Firebase
            $factory = new Factory();
            $firebase = $factory->withServiceAccount(config_path('firebase/credentials.json'))->create();
            
            $database = $firebase->getDatabase();
            
            // Test write
            $testRef = $database->getReference('test');
            $testRef->set([
                'message' => 'Connection successful!',
                'timestamp' => now()->toDateTimeString(),
                'status' => 'active'
            ]);
            
            // Test read
            $data = $testRef->getValue();
            
            return response()->json([
                'status' => 'success',
                'message' => 'Connection to Firebase successful!',
                'data' => $data,
                'timestamp' => now()
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ], 500);
        }
    }

    public function testWrite()
    {
        try {
            $firebase = (new Factory())
                ->withServiceAccount(config_path('firebase/credentials.json'))
                ->create();
            
            $database = $firebase->getDatabase();
            
            $userId = 'test-user-' . uniqid();
            $data = [
                'name' => 'Test User',
                'email' => 'test@rotation.local',
                'created_at' => now()->timestamp,
                'notes' => [
                    'note-1' => [
                        'title' => 'Test Note',
                        'content' => 'This is a test note',
                        'created_at' => now()->timestamp
                    ]
                ]
            ];
            
            $database->getReference("users/{$userId}")->set($data);
            
            return response()->json([
                'status' => 'success',
                'message' => 'Data written successfully!',
                'userId' => $userId,
                'data' => $data
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function testRead()
    {
        try {
            $firebase = (new Factory())
                ->withServiceAccount(config_path('firebase/credentials.json'))
                ->create();
            
            $database = $firebase->getDatabase();
            
            $users = $database->getReference('users')->getValue();
            $testData = $database->getReference('test')->getValue();
            
            return response()->json([
                'status' => 'success',
                'message' => 'Data read successfully!',
                'usersCount' => count($users ?? []),
                'users' => $users,
                'testData' => $testData
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function testDelete()
    {
        try {
            $firebase = (new Factory())
                ->withServiceAccount(config_path('firebase/credentials.json'))
                ->create();
            
            $database = $firebase->getDatabase();
            
            $database->getReference('test')->remove();
            
            return response()->json([
                'status' => 'success',
                'message' => 'Test data deleted successfully!'
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function testStructure()
    {
        try {
            $firebase = (new Factory())
                ->withServiceAccount(config_path('firebase/credentials.json'))
                ->create();
            
            $database = $firebase->getDatabase();
            
            // Create sample structure
            $sampleData = [
                'users' => [
                    'user-001' => [
                        'name' => 'John Doe',
                        'email' => 'john@example.com',
                        'avatar' => 'https://via.placeholder.com/150',
                        'created_at' => now()->timestamp
                    ]
                ],
                'notes' => [
                    'note-001' => [
                        'userId' => 'user-001',
                        'title' => 'Catatan Pertama',
                        'content' => 'Ini adalah catatan pertama saya',
                        'tags' => ['pelajaran', 'penting'],
                        'color' => 'blue',
                        'isPinned' => false,
                        'created_at' => now()->timestamp
                    ]
                ],
                'moods' => [
                    'mood-001' => [
                        'userId' => 'user-001',
                        'emotion' => 'happy',
                        'intensity' => 4,
                        'reason' => 'Hari yang baik',
                        'date' => now()->timestamp
                    ]
                ],
                'schedule' => [
                    'schedule-001' => [
                        'userId' => 'user-001',
                        'title' => 'Belajar Matematika',
                        'description' => 'Pelajari bab 5',
                        'startTime' => now()->timestamp,
                        'endTime' => now()->addHours(2)->timestamp,
                        'isCompleted' => false
                    ]
                ],
                'finance' => [
                    'transaction-001' => [
                        'userId' => 'user-001',
                        'type' => 'expense',
                        'category' => 'food',
                        'amount' => 50000,
                        'description' => 'Beli makan siang',
                        'date' => now()->timestamp
                    ]
                ],
                'curhats' => [
                    'curhat-001' => [
                        'userId' => 'user-001',
                        'content' => 'Aku merasa lelah hari ini',
                        'category' => 'stress',
                        'isAnonymous' => false,
                        'likes' => 0,
                        'created_at' => now()->timestamp
                    ]
                ]
            ];
            
            foreach ($sampleData as $key => $data) {
                $database->getReference($key)->set($data);
            }
            
            return response()->json([
                'status' => 'success',
                'message' => 'Database structure created successfully!',
                'structure' => array_keys($sampleData)
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function viewStructure()
    {
        try {
            $firebase = (new Factory())
                ->withServiceAccount(config_path('firebase/credentials.json'))
                ->create();
            
            $database = $firebase->getDatabase();
            $allData = $database->getReference('/')->getValue();
            
            return view('test.structure', ['data' => $allData]);
        } catch (Exception $e) {
            return view('test.structure', ['error' => $e->getMessage()]);
        }
    }
}