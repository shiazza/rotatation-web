<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\ProductivityController;
use App\Http\Controllers\CurhatController;
use App\Http\Controllers\InteractionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\ProfileController;

use App\Http\Controllers\MoodController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Authentication
Route::middleware('mobile.key')->group(function () {
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
    // Add Register for Mobile
    Route::post('/register', [\App\Http\Controllers\Auth\RegisteredUserController::class, 'store']);
});
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware(['firebase.auth', 'mobile.key']);

// Protected Routes
Route::middleware(['firebase.auth', 'mobile.key'])->group(function () {

    // Productivity Hub (Notes)
    Route::get('/folders', [ProductivityController::class, 'indexFolders']);
    Route::post('/folders', [ProductivityController::class, 'storeFolder']);
    Route::put('/folders/{id}', [ProductivityController::class, 'updateFolder']);
    Route::delete('/folders/{id}', [ProductivityController::class, 'destroyFolder']);

    Route::get('/folders/{folderId}/records', [ProductivityController::class, 'indexRecords']);
    Route::post('/folders/{folderId}/records', [ProductivityController::class, 'storeRecord']);
    Route::put('/records/{id}', [ProductivityController::class, 'updateRecord']);
    Route::delete('/records/{id}', [ProductivityController::class, 'destroyRecord']);
    Route::put('/records/{id}/todo/{index}', [ProductivityController::class, 'toggleTodo']);

    Route::get('/summary', [ProductivityController::class, 'summary']);

    // Mental Health (Curhat)
    Route::get('/curhats', [CurhatController::class, 'index']);
    Route::post('/curhats', [CurhatController::class, 'store']);
    Route::get('/curhats/{id}', [CurhatController::class, 'show']);
    Route::delete('/curhats/{id}', [CurhatController::class, 'destroy']);

    // Alias for consistency (singular form often used)
    Route::get('/curhat/{id}', [CurhatController::class, 'show']);
    Route::post('/curhat', [CurhatController::class, 'store']);

    // Moods
    Route::post('/moods', [MoodController::class, 'store']);
    Route::get('/moods/stats', [MoodController::class, 'getStats']);

    // Social & Interaction
    Route::post('/like', [InteractionController::class, 'toggleLike']);
    Route::post('/support', [InteractionController::class, 'toggleSupport']);
    Route::get('/comments', [InteractionController::class, 'indexComments']);
    Route::post('/comments', [InteractionController::class, 'storeComment']);
    Route::delete('/comments/{id}', [InteractionController::class, 'destroyComment']);
    
    Route::get('/community-posts', [CommunityController::class, 'index']);
    Route::post('/community-posts', [CommunityController::class, 'store']);
    Route::get('/community-posts/{id}', [CommunityController::class, 'show']);
    Route::delete('/community-posts/{id}', [CommunityController::class, 'destroy']);

    // Alias for consistency with Web routes
    Route::get('/community-feed', [CommunityController::class, 'index']);
    Route::post('/community-feed', [CommunityController::class, 'store']);
    Route::get('/community-feed/{id}', [CommunityController::class, 'show']);
    Route::delete('/community-feed/{id}', [CommunityController::class, 'destroy']);

    // Security & Moderation
    Route::post('/reports', [ReportController::class, 'store']);
    
    // Profile
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::post('/profile', [ProfileController::class, 'update']);

    // Admin/Moderator Routes
    Route::middleware(['role:admin,moderator'])->group(function () {
        Route::get('/admin/reports', [ReportController::class, 'index']);
        Route::put('/admin/reports/{id}', [ReportController::class, 'update']);
    });
});

// Firebase Config Endpoint (as requested in original file)
Route::get('/fiber-db-config', function () {
    $firebaseConfig = config('services.firebase');
    return response()->json([
        'apiKey' => $firebaseConfig['apiKey'] ?? null,
        'authDomain' => $firebaseConfig['authDomain'] ?? null,
        'projectId' => $firebaseConfig['projectId'] ?? null,
        'storageBucket' => $firebaseConfig['storageBucket'] ?? null,
        'messagingSenderId' => $firebaseConfig['messagingSenderId'] ?? null,
        'appId' => $firebaseConfig['appId'] ?? null,
        'measurementId' => $firebaseConfig['measurementId'] ?? null,
    ]);
});
