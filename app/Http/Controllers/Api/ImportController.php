<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ImportDeckRequest;
use App\Http\Resources\ImportResource;
use App\Jobs\ImportDeckJob;
use App\Models\Import;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImportController extends Controller
{
    /**
     * Upload and initiate import of .apkg file
     */
    public function store(ImportDeckRequest $request): JsonResponse
    {
        $user = $request->user();
        $file = $request->file('file');

        // Generate unique filename
        $filename = Str::uuid() . '.apkg';
        $directory = "imports/temp/{$user->id}";

        // Store file temporarily using the 'local' disk (which maps to storage/app/private)
        $path = $file->storeAs($directory, $filename, 'local');

        // Get the full path using Storage facade to ensure it works in Docker
        $fullPath = Storage::disk('local')->path($path);

        // Create import record
        $import = Import::create([
            'user_id' => $user->id,
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $fullPath,
            'status' => 'pending',
            'progress' => 0,
        ]);

        // Dispatch job to queue
        ImportDeckJob::dispatch($import->id);

        return response()->json([
            'import_id' => $import->id,
            'status' => $import->status,
            'message' => 'Import started successfully',
        ], 201);
    }

    /**
     * Get import status and progress
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        $import = Import::where('user_id', $user->id)->findOrFail($id);

        return response()->json(new ImportResource($import));
    }

    /**
     * List user's import history
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $imports = Import::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return response()->json([
            'data' => ImportResource::collection($imports->items()),
            'meta' => [
                'current_page' => $imports->currentPage(),
                'last_page' => $imports->lastPage(),
                'per_page' => $imports->perPage(),
                'total' => $imports->total(),
            ],
        ]);
    }
}
