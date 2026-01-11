<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TempUploadRequest;
use App\Services\TempUploadService;
use Illuminate\Http\JsonResponse;

class TempUploadController extends Controller
{
    public function __construct(
        private readonly TempUploadService $tempUploadService
    ) {}

    /**
     * Upload a file to temporary storage.
     *
     * Returns the temporary filename that can be used when submitting the final form.
     */
    public function store(TempUploadRequest $request): JsonResponse
    {
        $file = $request->file('file');
        $result = $this->tempUploadService->uploadToTemp($file);

        // Verify the file was actually saved
        if (!$this->tempUploadService->tempFileExists($result['filename'])) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to save file to temporary storage',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'File uploaded to temporary storage',
            'data' => [
                'filename' => $result['filename'],
                'original_name' => $result['original_name'],
                'mime_type' => $result['mime_type'],
                'size' => $result['size'],
                'url' => $this->tempUploadService->getTempUrl($result['filename']),
            ],
        ], 201);
    }

    /**
     * Delete a temporary file.
     */
    public function destroy(string $filename): JsonResponse
    {
        $deleted = $this->tempUploadService->deleteTempFile($filename);

        if (!$deleted) {
            return response()->json([
                'success' => false,
                'message' => 'Temporary file not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Temporary file deleted',
        ]);
    }
}

