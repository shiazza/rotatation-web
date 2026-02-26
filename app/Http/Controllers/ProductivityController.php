<?php

namespace App\Http\Controllers;

use App\Services\ProductivityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductivityController extends Controller
{
    protected $productivityService;

    public function __construct(ProductivityService $productivityService)
    {
        $this->productivityService = $productivityService;
    }

    // View: Productivity Hub (Notes)
    public function index(Request $request)
    {
        $userId = $request->user()->id ?? $request->input('user_id');
        if (!$userId) return redirect()->route('login');

        $folders = $this->productivityService->getFolders($userId);
        
        // Transform folders (add defaults)
        $folders = array_map(function($f) {
            return array_merge([
                'icon' => 'fa-folder',
                'color' => 'text-slate-500',
                'count' => 0
            ], $f);
        }, $folders);

        $summary = $this->productivityService->calculateSummary($userId);
        
        // Handle folder selection
        $currentFolderId = $request->query('folder_id');
        $notes = [];
        $currentFolderName = 'Select a Folder';

        if ($currentFolderId) {
            $notes = $this->productivityService->getRecords($currentFolderId);
            // Find folder name
            foreach ($folders as $f) {
                if ($f['id'] === $currentFolderId) {
                    $currentFolderName = $f['name'];
                    break;
                }
            }
        } else {
            if (!empty($folders)) {
                $firstFolder = $folders[0];
                $currentFolderId = $firstFolder['id'];
                $currentFolderName = $firstFolder['name'];
                $notes = $this->productivityService->getRecords($currentFolderId);
            }
        }

        if ($request->wantsJson()) {
            return $this->successResponse([
                'folders' => $folders,
                'summary' => $summary,
                'notes' => $notes
            ]);
        }

        return view('notes.index', [
            'folders' => $folders,
            'summary' => $summary,
            'notes' => $notes,
            'currentFolderId' => $currentFolderId,
            'currentFolderName' => $currentFolderName
        ]);
    }

    // Create Note View
    public function create(Request $request)
    {
        $userId = $request->user()->id;
        $folders = $this->productivityService->getFolders($userId);
        return view('notes.create', ['folders' => $folders]);
    }

    // Store Note
    public function store(Request $request)
    {
        try {
            $user = $request->user();
            $userId = $user ? $user->id : $request->input('user_id');
            
            if (!$userId) {
                if ($request->wantsJson()) {
                    return response()->json(['message' => 'Unauthenticated'], 401);
                }
                return redirect()->route('login');
            }

            $validated = $request->validate([
                'title' => 'required|string|max:255',
                'description' => 'nullable|string', // Mobile field
                'content' => 'nullable|string', // Web field (map to description)
                'type' => 'nullable|string|in:task,note,finance',
                'status' => 'nullable|string|in:pending,completed',
                'amount' => 'nullable|numeric',
                'date' => 'nullable|date',
                'is_urgent' => 'nullable|boolean',
                'metadata' => 'nullable|array', // Allow direct metadata
                'folder_id' => 'nullable|string',
                
                // Legacy/Web fields to construct metadata if not provided
                'tags' => 'nullable|string',
                'color' => 'nullable|string',
                'due_date' => 'nullable|date',
                'nominal' => 'nullable|numeric',
                'finance_type' => 'nullable|in:income,expense',
                'todo_list' => 'nullable|string',
            ]);

            $folderId = $validated['folder_id'] ?? null;
            
            // If no folder selected, use or create Inbox (only if not provided)
            if (!$folderId) {
                $folders = $this->productivityService->getFolders($userId);
                foreach ($folders as $f) {
                    if (strtolower($f['name']) === 'inbox') {
                        $folderId = $f['id'];
                        break;
                    }
                }
                if (!$folderId) {
                    $folder = $this->productivityService->createFolder($userId, ['name' => 'Inbox', 'type' => 'Tasks', 'color' => '#808080', 'icon' => 'inbox']);
                    $folderId = $folder['id'];
                }
            }

            // Construct Metadata if not provided
            if (empty($validated['metadata'])) {
                // Process tags
                $tags = [];
                if (!empty($validated['tags'])) {
                    $tags = array_map('trim', explode(',', $validated['tags']));
                }

                // Process Todos
                $todos = [];
                if (!empty($validated['todo_list'])) {
                    $lines = preg_split('/\r\n|\r|\n/', $validated['todo_list']);
                    foreach ($lines as $line) {
                        $line = trim($line);
                        if (!empty($line)) {
                            $line = ltrim($line, '-*• ');
                            $todos[] = ['text' => $line, 'done' => false];
                        }
                    }
                } else {
                    // Parse from content if todo_list not provided
                    $content = $validated['content'] ?? ($validated['description'] ?? '');
                    if (preg_match_all('/^-\s+(.+?)(\r?\n|$)/m', $content, $matches)) {
                        foreach ($matches[1] as $todoText) {
                            $todos[] = ['text' => trim($todoText), 'done' => false];
                        }
                    }
                }

                $metadata = [
                    'tags' => $tags,
                    'color' => $validated['color'] ?? 'blue',
                    'due_date' => $validated['due_date'] ?? null,
                    'is_urgent' => $request->boolean('is_urgent'),
                    'nominal' => $validated['nominal'] ?? null,
                    'finance_type' => $validated['finance_type'] ?? null,
                    'todos' => $todos
                ];
            } else {
                $metadata = $validated['metadata'];
            }

            $noteData = [
                'type' => $validated['type'] ?? 'note',
                'title' => $validated['title'],
                'description' => $validated['description'] ?? ($validated['content'] ?? ''),
                'content' => $validated['content'] ?? ($validated['description'] ?? ''),
                'status' => $validated['status'] ?? 'pending',
                'amount' => $validated['amount'] ?? ($validated['nominal'] ?? 0),
                'date' => $validated['date'] ?? now()->toIso8601String(),
                'is_urgent' => $request->boolean('is_urgent'),
                'metadata' => $metadata // Pass as array, Service will handle
            ];

            $record = $this->productivityService->createRecord($userId, $folderId, $noteData);

            if ($request->wantsJson()) {
                return $this->successResponse($record, 'Record created successfully.', 201);
            }

            return redirect()->route('notes.index', ['folder_id' => $folderId])->with('success', 'Note created successfully!');
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Productivity Store Error: ' . $e->getMessage());
            if ($request->wantsJson()) {
                return $this->errorResponse('Internal Server Error: ' . $e->getMessage(), 500);
            }
            throw $e;
        }
    }

    // Show Note
    public function show(string $id)
    {
        $note = $this->productivityService->getRecord($id);
        if (!$note) abort(404);
        
        // Fetch folder info
        if (isset($note['folder_id'])) {
             $folder = $this->productivityService->getFolder($note['folder_id']);
             if ($folder) {
                 $note['folder_name'] = $folder['name'];
             }
        }

        return view('notes.show', ['note' => $note]);
    }

    // Edit Note View
    public function edit(Request $request, string $id)
    {
        $userId = $request->user()->id;
        $note = $this->productivityService->getRecord($id);
        if (!$note) abort(404);

        $folders = $this->productivityService->getFolders($userId);
        return view('notes.edit', ['note' => $note, 'folders' => $folders]);
    }

    // Update Note
    public function update(Request $request, string $id)
    {
        $userId = $request->user()->id;
        
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'nullable|string',
            'tags' => 'nullable|string',
            'color' => 'nullable|string',
            'folder_id' => 'nullable|string',
            'due_date' => 'nullable|date',
            'is_urgent' => 'nullable|boolean',
            'nominal' => 'nullable|numeric',
            'finance_type' => 'nullable|in:income,expense',
            'todo_list' => 'nullable|string',
        ]);

        $currentNote = $this->productivityService->getRecord($id);
        if (!$currentNote) abort(404);

        // Merge existing metadata with updates
        $existingMetadata = isset($currentNote['metadata']) ? $currentNote['metadata'] : [];
        if (is_string($existingMetadata)) {
            $existingMetadata = json_decode($existingMetadata, true);
        }
        if (!is_array($existingMetadata)) {
            $existingMetadata = [];
        }
        
        // Process tags
        $tags = $existingMetadata['tags'] ?? [];
        if (isset($validated['tags'])) {
            $tags = array_map('trim', explode(',', $validated['tags']));
        }

        // Process Todos
        $todos = $existingMetadata['todos'] ?? [];
        if (isset($validated['todo_list'])) {
             $lines = preg_split('/\r\n|\r|\n/', $validated['todo_list']);
             $todos = []; // Replace existing if new list provided
             foreach ($lines as $line) {
                $line = trim($line);
                if (!empty($line)) {
                    $line = ltrim($line, '-*• ');
                    $todos[] = ['text' => $line, 'done' => false];
                }
            }
        } else {
             // Parse from content if todo_list not provided
             $todos = [];
             $content = $validated['content'] ?? ($currentNote['content'] ?? '');
             if (preg_match_all('/^-\s+(.+?)(\r?\n|$)/m', $content, $matches)) {
                 foreach ($matches[1] as $todoText) {
                     $todos[] = ['text' => trim($todoText), 'done' => false];
                 }
             }
        }

        $metadata = array_merge($existingMetadata, [
            'tags' => $tags,
            'color' => $validated['color'] ?? ($existingMetadata['color'] ?? 'blue'),
            'due_date' => $validated['due_date'] ?? ($existingMetadata['due_date'] ?? null),
            'is_urgent' => $request->has('is_urgent') ? true : ($existingMetadata['is_urgent'] ?? false),
            'nominal' => $validated['nominal'] ?? ($existingMetadata['nominal'] ?? null),
            'finance_type' => $validated['finance_type'] ?? ($existingMetadata['finance_type'] ?? null),
            'todos' => $todos
        ]);

        $noteData = [
            'title' => $validated['title'],
            'content' => $validated['content'] ?? $currentNote['content'],
            'folder_id' => $validated['folder_id'] ?? $currentNote['folder_id'],
            'metadata' => json_encode($metadata),
            'updated_at' => time()
        ];

        $this->productivityService->updateRecord($id, $noteData);

        return redirect()->route('notes.show', $id)->with('success', 'Note updated successfully!');
    }

    public function destroy(string $id)
    {
        $this->productivityService->deleteRecord($id);
        return redirect()->route('notes.index')->with('success', 'Note deleted successfully!');
    }

    // Toggle Todo Status
    public function toggleTodo(Request $request, string $id, int $index)
    {
        $userId = $request->user()->id;
        $note = $this->productivityService->getRecord($id);
        if (!$note) return response()->json(['message' => 'Note not found'], 404);

        $metadata = isset($note['metadata']) ? (is_string($note['metadata']) ? json_decode($note['metadata'], true) : $note['metadata']) : [];
        $todos = $metadata['todos'] ?? [];

        if (isset($todos[$index])) {
            // Toggle or set specific value
            $newState = $request->has('done') ? $request->boolean('done') : !$todos[$index]['done'];
            $todos[$index]['done'] = $newState;
            $metadata['todos'] = $todos;
            
            // Prepare update data - preserve other fields
            $updateData = [
                'title' => $note['title'],
                'content' => $note['content'] ?? '',
                'folder_id' => $note['folder_id'] ?? null,
                'metadata' => json_encode($metadata),
                'updated_at' => time()
            ];
            
            $this->productivityService->updateRecord($id, $updateData);
            
            return response()->json(['success' => true, 'done' => $newState]);
        }
        
        return response()->json(['message' => 'Todo item not found'], 404);
    }

    // API Methods
    public function indexFolders(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $folders = $this->productivityService->getFolders($userId);
        return $this->successResponse($folders);
    }

    public function storeFolder(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $validated = $request->validate([
            'name' => 'required|string|max:50',
            'color' => 'nullable|string',
            'icon' => 'nullable|string'
        ]);

        $folder = $this->productivityService->createFolder($userId, $validated);
        return $this->successResponse($folder, 'Folder berhasil dibuat.', 201);
    }

    public function updateFolder(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:50',
            'color' => 'nullable|string',
            'icon' => 'nullable|string'
        ]);

        $folder = $this->productivityService->updateFolder($id, $validated);
        return $this->successResponse($folder, 'Folder berhasil diperbarui.');
    }

    public function destroyFolder(string $id): JsonResponse
    {
        $this->productivityService->deleteFolder($id);
        return $this->successResponse(null, 'Folder berhasil dihapus.');
    }

    public function indexRecords(Request $request, string $folderId): JsonResponse
    {
        $records = $this->productivityService->getRecords($folderId);
        return $this->successResponse($records);
    }

    public function storeRecord(Request $request, string $folderId): JsonResponse
    {
        $userId = $request->user()->id;
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'nullable|string',
            'type' => 'nullable|string|in:note,task,finance',
            'metadata' => 'nullable|array',
            // Convenience fields for API parity with Web
            'tags' => 'nullable|string',
            'color' => 'nullable|string',
            'due_date' => 'nullable|date',
            'is_urgent' => 'nullable|boolean',
            'nominal' => 'nullable|numeric',
            'finance_type' => 'nullable|in:income,expense',
            'todo_list' => 'nullable|string',
        ]);
        
        $data = [
            'title' => $validated['title'],
            'content' => $validated['content'] ?? '',
            'type' => $validated['type'] ?? 'note',
            'folder_id' => $folderId
        ];

        // Prepare Metadata
        $metadata = $validated['metadata'] ?? [];

        // 1. Tags
        if (!empty($validated['tags'])) {
            $tags = array_map('trim', explode(',', $validated['tags']));
            $metadata['tags'] = $tags;
        }

        // 2. Color
        if (!empty($validated['color'])) {
            $metadata['color'] = $validated['color'];
        }

        // 3. Due Date & Urgent
        if (!empty($validated['due_date'])) $metadata['due_date'] = $validated['due_date'];
        if ($request->has('is_urgent')) $metadata['is_urgent'] = true;

        // 4. Finance
        if (isset($validated['nominal'])) $metadata['nominal'] = $validated['nominal'];
        if (isset($validated['finance_type'])) $metadata['finance_type'] = $validated['finance_type'];

        // 5. Todos
        if (!empty($validated['todo_list'])) {
            $lines = preg_split('/\r\n|\r|\n/', $validated['todo_list']);
            $todos = [];
            foreach ($lines as $line) {
                $line = trim($line);
                if (!empty($line)) {
                    $line = ltrim($line, '-*• ');
                    $todos[] = ['text' => $line, 'done' => false];
                }
            }
            $metadata['todos'] = $todos;
        }

        // Encode metadata
        $data['metadata'] = json_encode($metadata);

        $record = $this->productivityService->createRecord($userId, $folderId, $data);
        return $this->successResponse($record, 'Catatan berhasil dibuat.', 201);
    }

    public function updateRecord(Request $request, string $id): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'content' => 'nullable|string',
            'folder_id' => 'sometimes|string',
            'metadata' => 'nullable|array',
            // Convenience fields
            'tags' => 'nullable|string',
            'color' => 'nullable|string',
            'due_date' => 'nullable|date',
            'is_urgent' => 'nullable|boolean',
            'nominal' => 'nullable|numeric',
            'finance_type' => 'nullable|in:income,expense',
            'todo_list' => 'nullable|string',
        ]);
        
        // Fetch existing record to merge metadata
        $currentRecord = $this->productivityService->getRecord($id);
        if (!$currentRecord) return $this->errorResponse('Catatan tidak ditemukan.', 404);

        $existingMetadata = isset($currentRecord['metadata']) ? json_decode($currentRecord['metadata'], true) : [];
        $newMetadata = $validated['metadata'] ?? [];

        // Merge logic similar to Web update
        // 1. Tags
        if (isset($validated['tags'])) {
            $newMetadata['tags'] = array_map('trim', explode(',', $validated['tags']));
        }
        
        // 2. Color
        if (isset($validated['color'])) $newMetadata['color'] = $validated['color'];
        
        // 3. Due Date & Urgent
        if (isset($validated['due_date'])) $newMetadata['due_date'] = $validated['due_date'];
        if ($request->has('is_urgent')) $newMetadata['is_urgent'] = true; // Only set true if present, usually
        
        // 4. Finance
        if (isset($validated['nominal'])) $newMetadata['nominal'] = $validated['nominal'];
        if (isset($validated['finance_type'])) $newMetadata['finance_type'] = $validated['finance_type'];

        // 5. Todos
        if (isset($validated['todo_list'])) {
             $lines = preg_split('/\r\n|\r|\n/', $validated['todo_list']);
             $todos = [];
             foreach ($lines as $line) {
                $line = trim($line);
                if (!empty($line)) {
                    $line = ltrim($line, '-*• ');
                    $todos[] = ['text' => $line, 'done' => false];
                }
            }
            $newMetadata['todos'] = $todos;
        }

        $finalMetadata = array_merge($existingMetadata, $newMetadata);

        $data = [
            'metadata' => json_encode($finalMetadata)
        ];
        if (isset($validated['title'])) $data['title'] = $validated['title'];
        if (isset($validated['content'])) $data['content'] = $validated['content'];
        if (isset($validated['folder_id'])) $data['folder_id'] = $validated['folder_id'];

        $this->productivityService->updateRecord($id, $data);
        return $this->successResponse(array_merge($currentRecord, $data), 'Catatan berhasil diperbarui.');
    }

    public function destroyRecord(string $id): JsonResponse
    {
        $this->productivityService->deleteRecord($id);
        return $this->successResponse(null, 'Catatan berhasil dihapus.');
    }

    public function summary(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $summary = $this->productivityService->calculateSummary($userId);
        return $this->successResponse($summary);
    }
}
