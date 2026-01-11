<?php

namespace App\Services;

use App\Models\Card;
use App\Models\CardMedia;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class CardMediaService
{
    public function __construct(
        private readonly TempUploadService $tempUploadService
    ) {}

    /**
     * Create media for a card from a temp file.
     */
    public function createMediaFromTemp(
        Card $card,
        string $tempFilename,
        string $mediaType,
        string $side = 'front',
        int $position = 0
    ): CardMedia {
        // Verify temp file exists
        if (!$this->tempUploadService->tempFileExists($tempFilename)) {
            throw new \InvalidArgumentException("Temp file does not exist: {$tempFilename}");
        }

        // Move from temp to permanent location
        $destinationPath = "cards/{$card->id}/{$mediaType}/{$tempFilename}";
        $filePath = $this->tempUploadService->moveFromTemp($tempFilename, $destinationPath);

        // Get file info from storage
        $fileSize = Storage::disk('public')->size($filePath);
        $mimeType = Storage::disk('public')->mimeType($filePath);

        // Create media record
        $media = CardMedia::create([
            'card_id' => $card->id,
            'media_type' => $mediaType,
            'file_path' => $filePath,
            'file_name' => $tempFilename,
            'file_size' => $fileSize,
            'mime_type' => $mimeType,
            'side' => $side,
            'position' => $position,
        ]);

        Log::info('Card media created from temp file', [
            'media_id' => $media->id,
            'card_id' => $card->id,
            'file_path' => $filePath,
        ]);

        return $media;
    }

    /**
     * Delete a media file from storage.
     */
    public function deleteMediaFile(string $filePath): bool
    {
        if (Storage::disk('public')->exists($filePath)) {
            return Storage::disk('public')->delete($filePath);
        }

        return false;
    }

    /**
     * Delete all media files for a card.
     */
    public function deleteCardMedia(Card $card): void
    {
        foreach ($card->media as $media) {
            $this->deleteMediaFile($media->file_path);
        }

        $card->media()->delete();
    }

    /**
     * Get the full URL for a media file.
     */
    public function getMediaUrl(string $filePath): string
    {
        return Storage::disk('public')->url($filePath);
    }
}
