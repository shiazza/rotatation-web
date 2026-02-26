<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Services\FirebaseService;

try {
    echo "Testing Firebase Connection...\n";
    echo "FIREBASE_CREDENTIALS: " . env('FIREBASE_CREDENTIALS') . "\n";
    echo "FIREBASE_PROJECT: " . env('FIREBASE_PROJECT') . "\n";
    
    $service = app(FirebaseService::class);
    $firestore = $service->getFirestore()->database();
    
    // Try to list a collection to verify access
    $collections = $firestore->collections();
    echo "Successfully connected to Firestore!\n";
    echo "Available collections:\n";
    foreach ($collections as $collection) {
        echo "- " . $collection->id() . "\n";
    }
    
} catch (\Throwable $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
}
