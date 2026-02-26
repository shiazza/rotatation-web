<?php

namespace App\Services;

use Kreait\Firebase\Exception\FirebaseException;
use Kreait\Firebase\Exception\Auth\FailedToVerifyToken;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class UserService
{
    protected $firebase;
    protected $firestore;
    protected $auth;

    public function __construct(FirebaseService $firebase)
    {
        $this->firebase = $firebase;
        $this->firestore = $firebase->getFirestore()->database();
        $this->auth = $firebase->getAuth();
    }

    public function createApiToken(string $userId)
    {
        $token = Str::random(64);
        
        try {
            // Store token in a dedicated collection for fast lookup
            // Use the token string as the document ID
            $this->firestore->collection('api_tokens')->document($token)->set([
                'user_id' => $userId,
                'created_at' => time(),
                'last_used_at' => time(),
                'device' => 'mobile' // Optional metadata
            ]);
            
            return $token;
        } catch (FirebaseException $e) {
            // Fallback or retry? For now, just throw or return null
            throw new \Exception("Failed to generate API token: " . $e->getMessage());
        }
    }

    public function verifyApiToken(string $token)
    {
        try {
            $doc = $this->firestore->collection('api_tokens')->document($token)->snapshot();
            
            if ($doc->exists()) {
                $data = $doc->data();
                // Optional: Check expiration?
                
                // Update last used
                // $this->firestore->collection('api_tokens')->document($token)->update([
                //     ['path' => 'last_used_at', 'value' => time()]
                // ]);
                // Updating on every request might be too many writes. Skip for now.
                
                return $data['user_id'];
            }
        } catch (\Exception $e) {
            return null;
        }
        
        return null;
    }

    public function revokeApiToken(string $token)
    {
        try {
            $this->firestore->collection('api_tokens')->document($token)->delete();
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function authenticate(string $email, string $password, ?string $fcmToken = null)
    {
        try {
            // Option 1: Verify against Firestore users collection
            $usersRef = $this->firestore->collection('users');
            $query = $usersRef->where('email', '=', $email)->limit(1);
            $snapshot = $query->documents();
            $docs = $snapshot->rows();
            
            if (empty($docs)) {
                \Illuminate\Support\Facades\Log::warning('Login Failed: User not found in Firestore', ['email' => $email]);
                throw ValidationException::withMessages([
                    'email' => ['Akun tidak ditemukan. Silakan daftar terlebih dahulu.'],
                ]);
            }

            $userDoc = $docs[0];
            
            $userData = $userDoc->data();
            $userData['id'] = (string)$userDoc->id(); // Ensure ID is string
            
            // Verify password
            if (!Hash::check($password, $userData['password'] ?? '')) {
                 \Illuminate\Support\Facades\Log::warning('Login Failed: Password mismatch', ['email' => $email]);
                 throw ValidationException::withMessages([
                    'password' => ['Password salah. Silakan coba lagi.'],
                ]);
            }

            // Store FCM Token
            if ($fcmToken) {
                $this->storeFcmToken($userDoc->id(), $fcmToken);
            }

            // Generate API Token (Simple Bearer Token for Mobile)
            $apiToken = $this->createApiToken($userDoc->id());

            // Also generate Firebase Custom Token if needed for client-side Firebase usage
            $customToken = $this->auth->createCustomToken($userDoc->id());

            return [
                'user' => array_merge(['id' => $userDoc->id()], $userData),
                'token' => $apiToken, // Use our simple API token for Bearer auth
                'firebase_token' => $customToken->toString(), // Optional: for client SDK
            ];

        } catch (FirebaseException $e) {
            throw ValidationException::withMessages([
                'email' => ['Firebase error: ' . $e->getMessage()],
            ]);
        }
    }

    public function storeFcmToken(string $userId, string $token)
    {
        try {
            $this->firestore->collection('device_tokens')->document($userId)->set([
                'fcm_token' => $token,
                'updated_at' => time(),
            ], ['merge' => true]);
        } catch (FirebaseException $e) {
            // Log error or ignore
        }
    }

    public function createUser(array $data)
    {
        $uuid = Str::uuid()->toString();
        $plainPassword = $data['password'];

        $data['password'] = Hash::make($plainPassword);
        
        // Default fields based on schema
        $data = array_merge([
            'role' => 'user',
            'photo' => 'https://ui-avatars.com/api/?name=' . urlencode($data['name']) . '&background=random',
            'bio' => '',
            'interests' => [],
            'created_at' => time(),
            'updated_at' => time(),
        ], $data);
        
        $this->firestore->collection('users')->document($uuid)->set($data);
        
        // Also create in Firebase Auth for easier integration
        try {
            $this->auth->createUser([
                'uid' => $uuid,
                'email' => $data['email'],
                'password' => $plainPassword,
            ]);
        } catch (\Exception $e) {
            // Ignore if auth user creation fails or handle accordingly
        }

        return array_merge(['id' => $uuid], $data);
    }

    public function updateUser(string $userId, array $data)
    {
        // Filter allowed fields to prevent overwriting sensitive data like password/role if not intended
        // But let's allow what's passed for now, assuming controller filters it.
        // Or better, explicit allow list.
        $allowed = ['name', 'email', 'bio', 'photo', 'interests'];
        // If admin, maybe role? But let's stick to profile updates.
        
        $updateData = array_intersect_key($data, array_flip($allowed));
        
        if (empty($updateData)) {
            return null;
        }

        $updateData['updated_at'] = time();
        
        $docRef = $this->firestore->collection('users')->document($userId);
        
        // Check if user exists
        if (!$docRef->snapshot()->exists()) {
             throw new \Exception("User not found");
        }
        
        $docRef->set($updateData, ['merge' => true]);
        
        return array_merge(['id' => $userId], $docRef->snapshot()->data());
    }

    public function getUsers(array $userIds)
    {
        if (empty($userIds)) {
            return [];
        }

        // Firestore 'in' query supports up to 10 items (or 30 depending on version).
        // Since we might have more, it's safer to fetch individually or use 'in' in chunks.
        // Or fetch all users if the collection is small (not scalable).
        // Best approach for now: Fetch individually in parallel (or loop) since IDs are keys.
        // Actually, getAll() with field masks is efficient? No.
        
        // Let's use get() on documents directly.
        $users = [];
        
        // Chunking 10 at a time for 'in' query if using documentId()
        // But documentId() filtering is weird in some SDKs.
        // Simplest: Loop and get. Firestore is fast enough for 20-50 items.
        // Optimization: Use getAll if available in PHP SDK.
        
        // Check if we can use whereIn with documentId()
        // $docs = $this->firestore->collection('users')->where(FieldPath::documentId(), 'in', $userIds)->documents();
        
        // Fallback: Loop
        foreach ($userIds as $id) {
            $doc = $this->firestore->collection('users')->document($id)->snapshot();
            if ($doc->exists()) {
                $users[$id] = array_merge(['id' => $doc->id()], $doc->data());
            }
        }
        
        return $users;
    }
}
