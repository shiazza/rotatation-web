<?php

namespace App\Providers;

use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use App\Models\FirebaseUser;
use App\Services\FirebaseService;

class FirebaseUserProvider implements UserProvider
{
    protected $firestore;

    public function __construct(FirebaseService $firebaseService)
    {
        // We need to instantiate FirebaseService here or pass the firestore instance
        // But since we can resolve FirebaseService from container, we'll use it.
        $this->firestore = $firebaseService->getFirestore()->database();
    }

    /**
     * Retrieve a user by their unique identifier.
     *
     * @param  mixed  $identifier
     * @return \Illuminate\Contracts\Auth\Authenticatable|null
     */
    public function retrieveById($identifier)
    {
        try {
            $doc = $this->firestore->collection('users')->document($identifier)->snapshot();
            if ($doc->exists()) {
                $data = $doc->data();
                // Ensure ID is set
                $data['id'] = $identifier;
                return new FirebaseUser($data);
            }
        } catch (\Exception $e) {
            // Log error if needed
        }
        return null;
    }

    /**
     * Retrieve a user by their unique identifier and "remember me" token.
     *
     * @param  mixed  $identifier
     * @param  string  $token
     * @return \Illuminate\Contracts\Auth\Authenticatable|null
     */
    public function retrieveByToken($identifier, $token)
    {
        $user = $this->retrieveById($identifier);
        if ($user && $user->getRememberToken() === $token) {
            return $user;
        }
        return null;
    }

    /**
     * Update the "remember me" token for the given user in storage.
     *
     * @param  \Illuminate\Contracts\Auth\Authenticatable  $user
     * @param  string  $token
     * @return void
     */
    public function updateRememberToken(Authenticatable $user, $token)
    {
        try {
            $this->firestore->collection('users')->document($user->getAuthIdentifier())->set([
                'remember_token' => $token
            ], ['merge' => true]);
        } catch (\Exception $e) {
            // Ignore
        }
    }

    /**
     * Retrieve a user by the given credentials.
     *
     * @param  array  $credentials
     * @return \Illuminate\Contracts\Auth\Authenticatable|null
     */
    public function retrieveByCredentials(array $credentials)
    {
        // This is used for Auth::attempt($credentials)
        // We need to find the user by email (or username)
        if (empty($credentials) || !array_key_exists('email', $credentials)) {
            return null;
        }

        try {
            $query = $this->firestore->collection('users')
                ->where('email', '=', $credentials['email'])
                ->limit(1);
            
            $snapshot = $query->documents();
            $docs = $snapshot->rows();

            if (!empty($docs)) {
                $doc = $docs[0];
                $data = $doc->data();
                $data['id'] = $doc->id();
                return new FirebaseUser($data);
            }
        } catch (\Exception $e) {
            // Ignore
        }
        return null;
    }

    /**
     * Validate a user against the given credentials.
     *
     * @param  \Illuminate\Contracts\Auth\Authenticatable  $user
     * @param  array  $credentials
     * @return bool
     */
    public function validateCredentials(Authenticatable $user, array $credentials)
    {
        // Verify password
        // Assuming 'password' is the key in credentials
        $plain = $credentials['password'];
        $hashed = $user->getAuthPassword();

        return \Illuminate\Support\Facades\Hash::check($plain, $hashed);
    }

    /**
     * Rehash the user's password if required.
     *
     * @param  \Illuminate\Contracts\Auth\Authenticatable  $user
     * @param  array  $credentials
     * @param  bool  $force
     * @return bool
     */
    public function rehashPasswordIfRequired(Authenticatable $user, array $credentials, bool $force = false)
    {
        // Not implemented for now
        return false;
    }
}
