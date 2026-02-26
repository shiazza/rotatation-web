<?php
require __DIR__ . '/vendor/autoload.php';

use Google\Cloud\Firestore\FirestoreClient;

$credentialsPath = __DIR__ . '/storage/app/firebase/noteapps-813aa-firebase-adminsdk-fbsvc-7960c7bfe2.json';

echo "Testing Firestore Connection...\n";
echo "Credentials: $credentialsPath\n";

if (!file_exists($credentialsPath)) {
    echo "ERROR: Credentials file not found!\n";
    exit(1);
}

try {
    $firestore = new FirestoreClient([
        'keyFilePath' => $credentialsPath,
    ]);

    echo "Client created. Fetching collections...\n";

    $collections = $firestore->collections();
    echo "Collections fetched:\n";
    foreach ($collections as $collection) {
        echo "- " . $collection->name() . "\n";
    }
    echo "Success!\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Trace: " . $e->getTraceAsString() . "\n";
}
