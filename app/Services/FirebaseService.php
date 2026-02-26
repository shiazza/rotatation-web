<?php

namespace App\Services;

use Kreait\Firebase\Factory;
use Kreait\Firebase\Contract\Auth;
use Kreait\Firebase\Contract\Firestore;
use Kreait\Firebase\Firestore as FirestoreImpl;

class FirebaseService
{
    protected $auth;
    protected $firestore;

    public function __construct()
    {
        // Use the 'app' project configuration which reads from FIREBASE_CREDENTIALS env
        $credentials = config('firebase.projects.app.credentials');
        
        // If config returns relative path (from env), resolve it relative to base path
        if (is_string($credentials) && !file_exists($credentials) && !str_starts_with($credentials, '/')) {
             $resolvedPath = base_path($credentials);
             if (file_exists($resolvedPath)) {
                 $credentials = $resolvedPath;
             }
        }

        // Try to disable gRPC requirement via env vars
        putenv('GOOGLE_CLOUD_DISABLE_GRPC=true');
        putenv('GOOGLE_CLOUD_ENABLE_REST_TRANSPORT=true');

        $factory = (new Factory)
            ->withServiceAccount($credentials);

        $this->auth = $factory->createAuth();

        // Manually create Firestore to strictly force REST transport
        // This bypasses potentially conflicting factory defaults
        $firestoreConfig = [
            'transport' => 'rest',
        ];

        if (is_array($credentials)) {
            $firestoreConfig['keyFile'] = $credentials;
            if (isset($credentials['project_id'])) {
                $firestoreConfig['projectId'] = $credentials['project_id'];
            }
        } else {
            $firestoreConfig['keyFilePath'] = $credentials;
        }

        // Try to get project ID from config if not set
        if (!isset($firestoreConfig['projectId'])) {
             $projectId = config('firebase.projects.app.project_id');
             if ($projectId) {
                 $firestoreConfig['projectId'] = $projectId;
             }
        }

        try {
            $this->firestore = FirestoreImpl::fromConfig($firestoreConfig);
        } catch (\Throwable $e) {
            // Fallback to factory creation if manual creation fails (though likely to fail same way if gRPC missing)
            // But if manual failed, maybe factory can handle it better? 
            // Actually, we want to see the error, but let's try factory as last resort with config
            try {
                 $this->firestore = $factory->withFirestoreClientConfig(['transport' => 'rest'])->createFirestore();
            } catch (\Throwable $ex) {
                // If both fail, throw the original error or a clear message
                throw $e;
            }
        }
    }

    public function getAuth(): Auth
    {
        return $this->auth;
    }

    public function getFirestore(): Firestore
    {
        return $this->firestore;
    }

    public function getDatabase(): \Kreait\Firebase\Contract\Database
    {
        return (new Factory)
            ->withServiceAccount(config('firebase.projects.app.credentials'))
            ->createDatabase();
    }
}
