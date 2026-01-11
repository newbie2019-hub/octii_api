<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TempUploadService
{
    private const TEMP_DIRECTORY = 'temp';

    /**
     * Upload a file to the temporary directory.
     *
     * @return array{filename: string, path: string, original_name: string, mime_type: string, size: int}
     */
    public function uploadToTemp(UploadedFile $file): array
    {
        $filename = $this->generateUniqueFilename($file->getClientOriginalName());
        $path = self::TEMP_DIRECTORY . '/' . $filename;

        Storage::disk('public')->putFileAs(self::TEMP_DIRECTORY, $file, $filename);

        Log::info('File uploaded to temp', [
            'filename' => $filename,
            'original_name' => $file->getClientOriginalName(),
            'size' => $file->getSize(),
        ]);

        return [
            'filename' => $filename,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
        ];
    }

    /**
     * Move a file from temp directory to its permanent location.
     */
    public function moveFromTemp(string $tempFilename, string $destinationPath): string
    {
        $tempPath = self::TEMP_DIRECTORY . '/' . $tempFilename;

        if (!Storage::disk('public')->exists($tempPath)) {
            throw new \InvalidArgumentException("Temp file does not exist: {$tempFilename}");
        }

        // Ensure destination directory exists
        $destinationDir = dirname($destinationPath);
        if (!Storage::disk('public')->exists($destinationDir)) {
            Storage::disk('public')->makeDirectory($destinationDir);
        }

        Storage::disk('public')->move($tempPath, $destinationPath);

        Log::info('File moved from temp', [
            'from' => $tempPath,
            'to' => $destinationPath,
        ]);

        return $destinationPath;
    }

    /**
     * Delete a file from the temp directory.
     */
    public function deleteTempFile(string $tempFilename): bool
    {
        $tempPath = self::TEMP_DIRECTORY . '/' . $tempFilename;

        if (Storage::disk('public')->exists($tempPath)) {
            Storage::disk('public')->delete($tempPath);

            Log::info('Temp file deleted', ['filename' => $tempFilename]);

            return true;
        }

        return false;
    }

    /**
     * Check if a temp file exists.
     */
    public function tempFileExists(string $tempFilename): bool
    {
        return Storage::disk('public')->exists(self::TEMP_DIRECTORY . '/' . $tempFilename);
    }

    /**
     * Get the full path of a temp file.
     */
    public function getTempPath(string $tempFilename): string
    {
        return self::TEMP_DIRECTORY . '/' . $tempFilename;
    }

    /**
     * Get the public URL of a temp file.
     */
    public function getTempUrl(string $tempFilename): string
    {
        return Storage::disk('public')->url(self::TEMP_DIRECTORY . '/' . $tempFilename);
    }

    /**
     * Cleanup expired temp files (older than specified hours).
     */
    public function cleanupExpiredTempFiles(int $hoursOld = 24): int
    {
        $files = Storage::disk('public')->files(self::TEMP_DIRECTORY);
        $deletedCount = 0;
        $expirationTime = now()->subHours($hoursOld)->timestamp;

        foreach ($files as $file) {
            $lastModified = Storage::disk('public')->lastModified($file);

            if ($lastModified < $expirationTime) {
                Storage::disk('public')->delete($file);
                $deletedCount++;
            }
        }

        if ($deletedCount > 0) {
            Log::info('Cleaned up expired temp files', ['count' => $deletedCount]);
        }

        return $deletedCount;
    }

    /**
     * Generate a unique filename to avoid collisions.
     */
    private function generateUniqueFilename(string $originalName): string
    {
        $extension = pathinfo($originalName, PATHINFO_EXTENSION);
        $baseName = pathinfo($originalName, PATHINFO_FILENAME);

        // Sanitize filename
        $baseName = Str::slug($baseName);

        // Add timestamp and random string for uniqueness
        $uniqueName = $baseName . '_' . time() . '_' . Str::random(8);

        return $extension ? "{$uniqueName}.{$extension}" : $uniqueName;
    }
}

