<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductivityController;
use App\Http\Controllers\MoodController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\CurhatController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\InteractionController;
// use App\Http\Controllers\NoteController;

/*
|--------------------------------------------------------------------------
| Rotation App - Web Routes Calibration
|--------------------------------------------------------------------------
*/

// --- Public Landing Page ---
// Folder: views/home.blade.php
Route::get('/', function () {
    return view('home');
})->name('home');

// --- Firebase Configuration for Frontend ---
Route::get('/firebase-config', function () {
    return response()->json(config('services.firebase'));
})->name('firebase-config');

// --- Auth Routes (Breeze/Sanctum) ---
require __DIR__.'/auth.php';

// --- Protected Routes (Must be Logged In) ---
Route::middleware(['auth', 'verified'])->group(function () {

   // 1. Dashboard 
   // Folder: views/dashboard/index.blade.php
   Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

   // 2. Notes Hub (3-in-1: Tasks, Finance, Notes)
   // Folder: views/notes/index.blade.php & views/notes/create.blade.php
   Route::get('/notes', [ProductivityController::class, 'index'])->name('notes.index');
   Route::get('/notes/create', [ProductivityController::class, 'create'])->name('notes.create');
   Route::post('/notes', [ProductivityController::class, 'store'])->name('notes.store');
   Route::get('/notes/{id}', [ProductivityController::class, 'show'])->name('notes.show');
   Route::get('/notes/{id}/edit', [ProductivityController::class, 'edit'])->name('notes.edit');
   Route::put('/notes/{id}', [ProductivityController::class, 'update'])->name('notes.update');
   Route::delete('/notes/{id}', [ProductivityController::class, 'destroy'])->name('notes.destroy');
   Route::put('/notes/{id}/todo/{index}', [ProductivityController::class, 'toggleTodo'])->name('notes.toggle-todo');
   
   Route::get('/notes-search', function () {
       return view('notes.index'); // Placeholder for search
   })->name('notes.search');

   // 3. Mood Tracker & Curhat (Mental Hub)
   // Folder: views/mood/index.blade.php
   Route::get('/mood', [MoodController::class, 'index'])->name('curhat-mood'); // Matches sidebar route name
   Route::post('/mood', [MoodController::class, 'store'])->name('mood.store');
   Route::post('/curhat', [CurhatController::class, 'store'])->name('curhat.store');
   Route::get('/curhat/{id}', [CurhatController::class, 'show'])->name('curhat.show');
   Route::delete('/curhat/{id}', [CurhatController::class, 'destroy'])->name('curhat.destroy');

   // 4. Finance Tracker
   // Folder: views/finance/index.blade.php
   Route::get('/finance', function () {
       return view('finance.index');
   })->name('finance.index');
   
   // 5. Skill Hub (New)
   Route::get('/skill', function () {
       // Assuming there is a view for this, or fallback to something
       if (view()->exists('skill.index')) {
           return view('skill.index');
       }
       return view('dashboard.index'); // Fallback
   })->name('skill-hub');

   // 6. Community Feed
   // Folder: views/people/feed.blade.php
   Route::get('/community-feed', [CommunityController::class, 'index'])->name('community-feed');
   Route::post('/community-feed', [CommunityController::class, 'store'])->name('community.store');
   Route::get('/community-feed/{id}', [CommunityController::class, 'show'])->name('community.show');
   Route::delete('/community-feed/{id}', [CommunityController::class, 'destroy'])->name('community.destroy');

   // 6. Profile & Activity
   Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
   Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
   Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

   // 7. Social Interactions (Like, Comment, Support)
   Route::post('/interaction/like', [InteractionController::class, 'like'])->name('interaction.like');
   Route::post('/interaction/support', [InteractionController::class, 'support'])->name('interaction.support');
   Route::post('/interaction/comment', [InteractionController::class, 'comment'])->name('interaction.comment');
   Route::delete('/interaction/comment/{id}', [InteractionController::class, 'destroyComment'])->name('interaction.comment.destroy');
});

// --- Testing Routes (Dev Only) ---
// Folder: views/test/index.blade.php
// Route::prefix('test')->name('test.')->group(function () {
//    Route::get('/', [TestController::class, 'index'])->name('index');
//    Route::post('/connection', [TestController::class, 'testConnection'])->name('connection');
//    Route::get('/read', [TestController::class, 'testRead'])->name('read');
// });