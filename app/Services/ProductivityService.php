<?php

namespace App\Services;

use Kreait\Firebase\Exception\FirebaseException;
use Google\Cloud\Firestore\Query;
use Illuminate\Support\Str;

class ProductivityService
{
    protected $firestore;

    public function __construct(FirebaseService $firebase)
    {
        $this->firestore = $firebase->getFirestore()->database();
    }

    // Folders (daily_records_parent)
    public function createFolder(string $userId, array $data)
    {
        $uuid = Str::uuid()->toString();
        $data['user_id'] = $userId;
        $data['created_at'] = now()->toIso8601String();
        $data['updated_at'] = now()->toIso8601String();
        
        // Ensure defaults for Mobile
        $data['type'] = $data['type'] ?? 'Notes';
        $data['color'] = $data['color'] ?? '#808080';
        $data['icon'] = $data['icon'] ?? 'folder';

        $this->firestore->collection('daily_records_parent')->document($uuid)->set($data);
        return array_merge(['id' => $uuid], $data);
    }

    public function getFolders(string $userId)
    {
        try {
            $snapshot = $this->firestore->collection('daily_records_parent')
                ->where('user_id', '=', $userId)
                ->documents();
                
            $folders = [];
            foreach ($snapshot as $doc) {
                $folders[] = array_merge(['id' => $doc->id()], $doc->data());
            }
            return $folders;
        } catch (\Exception $e) {
            return [];
        }
    }

    public function getFolder(string $folderId)
    {
        $snapshot = $this->firestore->collection('daily_records_parent')->document($folderId)->snapshot();
        if ($snapshot->exists()) {
            return array_merge(['id' => $snapshot->id()], $snapshot->data());
        }
        return null;
    }
    
    public function updateFolder(string $folderId, array $data)
    {
        $data['updated_at'] = date('c');
        $this->firestore->collection('daily_records_parent')->document($folderId)->set($data, ['merge' => true]);
        return array_merge(['id' => $folderId], $data);
    }

    public function deleteFolder(string $folderId)
    {
        // Should also delete children? Firestore doesn't cascade delete automatically.
        // For now, just delete the folder.
        $this->firestore->collection('daily_records_parent')->document($folderId)->delete();
    }

    // Records (daily_records_child)
    public function createRecord(string $userId, string $folderId, array $data)
    {
        $uuid = Str::uuid()->toString();
        $data['user_id'] = $userId;
        $data['folder_id'] = $folderId;
        $data['created_at'] = now()->toIso8601String();
        $data['updated_at'] = now()->toIso8601String();
        
        // Ensure metadata is JSON (stored as map in Firestore, but input might be array)
        if (isset($data['metadata']) && is_string($data['metadata'])) {
            $data['metadata'] = json_decode($data['metadata'], true);
        }

        $this->firestore->collection('daily_records_child')->document($uuid)->set($data);
        return array_merge(['id' => $uuid], $data);
    }

    public function getRecords(string $folderId)
    {
        $snapshot = $this->firestore->collection('daily_records_child')
            ->where('folder_id', '=', $folderId)
            ->documents();
            
        $records = [];
        foreach ($snapshot as $doc) {
            $data = $doc->data();
            // Ensure metadata is returned as array (Map) for Mobile
            if (isset($data['metadata']) && is_string($data['metadata'])) {
                $decoded = json_decode($data['metadata'], true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $data['metadata'] = $decoded;
                }
            }
            $records[] = array_merge(['id' => $doc->id()], $data);
        }
        return $records;
    }

    public function getRecord(string $id)
    {
        $snapshot = $this->firestore->collection('daily_records_child')->document($id)->snapshot();
        if ($snapshot->exists()) {
            $data = $snapshot->data();
            // Ensure metadata is returned as array (Map) for Mobile
            if (isset($data['metadata']) && is_string($data['metadata'])) {
                $decoded = json_decode($data['metadata'], true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $data['metadata'] = $decoded;
                }
            }
            return array_merge(['id' => $snapshot->id()], $data);
        }
        return null;
    }


    public function getUserRecords(string $userId)
    {
        $snapshot = $this->firestore->collection('daily_records_child')
            ->where('user_id', '=', $userId)
            ->documents();
            
        $records = [];
        foreach ($snapshot as $doc) {
            $records[] = array_merge(['id' => $doc->id()], $doc->data());
        }
        return $records;
    }
    
    public function updateRecord(string $recordId, array $data)
    {
        $data['updated_at'] = date('c');
        if (isset($data['metadata']) && is_string($data['metadata'])) {
            $data['metadata'] = json_decode($data['metadata'], true);
        }
        $this->firestore->collection('daily_records_child')->document($recordId)->set($data, ['merge' => true]);
        return array_merge(['id' => $recordId], $data);
    }

    public function deleteRecord(string $recordId)
    {
        $this->firestore->collection('daily_records_child')->document($recordId)->delete();
    }

    // Summary Logic
    public function calculateSummary(string $userId)
    {
        // Query all records for user directly (denormalized user_id)
        $snapshot = $this->firestore->collection('daily_records_child')
            ->where('user_id', '=', $userId)
            ->documents();
        
        $totalFinance = 0;
        $urgentTasks = 0;

        foreach ($snapshot as $doc) {
            $record = $doc->data();
            $meta = $record['metadata'] ?? [];
            // Handle if stored as string (should be map if saved correctly)
            if (is_string($meta)) $meta = json_decode($meta, true);
            if (!is_array($meta)) $meta = [];

            // Logic for finance (nominal)
            if (isset($meta['nominal']) && is_numeric($meta['nominal'])) {
                 $totalFinance += (float) $meta['nominal'];
            }
            
            // Logic for urgent tasks
            if (
                (isset($meta['is_urgent']) && $meta['is_urgent']) ||
                (isset($meta['priority']) && $meta['priority'] === 'urgent')
            ) {
                $urgentTasks++;
            }
        }

        return [
            'total_finance' => $totalFinance,
            'urgent_tasks' => $urgentTasks,
        ];
    }
}
