<?php

namespace App\Services;

use Kreait\Firebase\Exception\FirebaseException;
use App\Services\FirebaseService;
use Illuminate\Support\Str;

class SecurityService
{
    protected $firestore;

    public function __construct(FirebaseService $firebase)
    {
        $this->firestore = $firebase->getFirestore()->database();
    }

    public function createReport(string $reporterId, array $data)
    {
        $uuid = Str::uuid()->toString();
        $data['reporter_id'] = $reporterId;
        $data['status'] = 'pending'; // pending, reviewed, resolved, dismissed
        $data['created_at'] = time();
        $data['updated_at'] = time();
        
        $this->firestore->collection('reports')->document($uuid)->set($data);
        return array_merge(['id' => $uuid], $data);
    }

    public function getReports(?string $status = null)
    {
        $query = $this->firestore->collection('reports');
        if ($status) {
            $query = $query->where('status', '=', $status);
        }
        $query = $query->orderBy('created_at', 'DESC');
        
        $snapshot = $query->documents();
        $reports = [];
        foreach ($snapshot as $doc) {
            $reports[] = array_merge(['id' => $doc->id()], $doc->data());
        }
        return $reports;
    }

    public function updateReportStatus(string $reportId, string $status, ?string $moderatorId = null)
    {
        $data = [
            'status' => $status,
            'updated_at' => time(),
        ];
        if ($moderatorId) {
            $data['moderator_id'] = $moderatorId;
        }
        
        $this->firestore->collection('reports')->document($reportId)->set($data, ['merge' => true]);
        return array_merge(['id' => $reportId], $data);
    }
}
