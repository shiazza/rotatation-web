<?php

namespace App\Http\Controllers;

use App\Services\SecurityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    protected $securityService;

    public function __construct(SecurityService $securityService)
    {
        $this->securityService = $securityService;
    }

    public function store(Request $request): JsonResponse
    {
        $userId = $request->user()->id ?? $request->input('user_id');
        if (!$userId) return $this->errorResponse('Unauthorized', 401);

        $validated = $request->validate([
            'target_type' => 'required|in:curhat,community_post,comment,user',
            'target_id' => 'required|string',
            'reason' => 'required|string|max:500',
        ]);

        $report = $this->securityService->createReport($userId, $validated);
        return $this->successResponse($report, 'Laporan berhasil dikirim.', 201);
    }

    // Admin/Moderator only
    public function index(Request $request): JsonResponse
    {
        $status = $request->input('status');
        $reports = $this->securityService->getReports($status);
        return $this->successResponse($reports);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $userId = $request->user()->id ?? $request->input('user_id');
        
        $validated = $request->validate([
            'status' => 'required|in:pending,reviewed,resolved,dismissed',
        ]);

        $report = $this->securityService->updateReportStatus($id, $validated['status'], $userId);
        return $this->successResponse($report, 'Status laporan diperbarui.');
    }
}
