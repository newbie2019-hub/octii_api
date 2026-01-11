<?php

namespace App\Services;

use PDO;
use ZipArchive;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DeckParser
{
    private string $tempDir;
    private ?PDO $db = null;
    private array $mediaMap = [];

    public function __construct(private string $apkgPath)
    {
        $this->tempDir = storage_path('app/temp/' . Str::uuid());
    }

    public function extract(): bool
    {
        if (!file_exists($this->apkgPath)) {
            throw new \Exception("File not found: {$this->apkgPath}");
        }

        $zip = new ZipArchive();
        if ($zip->open($this->apkgPath) !== true) {
            throw new \Exception("Failed to open archive: {$this->apkgPath}");
        }

        if (!is_dir($this->tempDir)) {
            mkdir($this->tempDir, 0755, true);
        }

        $zip->extractTo($this->tempDir);
        $zip->close();

        // Load media mapping
        $mediaFile = $this->tempDir . '/media';
        if (file_exists($mediaFile)) {
            $mediaContent = file_get_contents($mediaFile);
            $this->mediaMap = json_decode($mediaContent, true) ?? [];
        }

        return true;
    }

    public function connectDatabase(): void
    {
        $dbPath = $this->tempDir . '/collection.anki21';
        if (!file_exists($dbPath)) {
            $dbPath = $this->tempDir . '/collection.anki2';
        }

        if (!file_exists($dbPath)) {
            throw new \Exception("SQLite database not found in archive");
        }

        $this->db = new PDO("sqlite:{$dbPath}");
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    public function getDecks(): array
    {
        if (!$this->db) {
            throw new \Exception("Database not connected");
        }

        $stmt = $this->db->query("SELECT decks FROM col");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$result || !isset($result['decks'])) {
            return [];
        }

        $decksJson = json_decode($result['decks'], true);
        $decks = [];

        foreach ($decksJson as $deckId => $deckData) {
            if ($deckId == 1) {
                continue; // Skip default deck
            }

            $name = $deckData['name'] ?? '';
            $decks[] = [
                'id' => $deckId,
                'name' => $name,
                'description' => $deckData['desc'] ?? '',
            ];
        }

        return $decks;
    }

    public function getCards(): \Generator
    {
        if (!$this->db) {
            throw new \Exception("Database not connected");
        }

        // Get notes with their fields
        $stmt = $this->db->query("
            SELECT
                n.id as note_id,
                n.mid as model_id,
                n.flds as fields,
                c.id as card_id,
                c.did as deck_id,
                c.ord as card_order
            FROM notes n
            JOIN cards c ON c.nid = n.id
            ORDER BY c.id
        ");

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $fields = explode("\x1f", $row['fields']);

            // Basic card type: first field is front, second is back
            $front = $fields[0] ?? '';
            $back = $fields[1] ?? '';

            yield [
                'note_id' => $row['note_id'],
                'card_id' => $row['card_id'],
                'deck_id' => $row['deck_id'],
                'front' => $front,
                'back' => $back,
                'card_type' => 'basic',
                'external_id' => $row['card_id'],
            ];
        }
    }

    public function extractMedia(string $htmlContent): array
    {
        $mediaFiles = [];

        // Extract [sound:filename] references
        preg_match_all('/\[sound:(.*?)\]/', $htmlContent, $soundMatches);
        foreach ($soundMatches[1] as $filename) {
            $mediaFiles[] = [
                'type' => 'audio',
                'filename' => $filename,
            ];
        }

        // Extract <img src="filename"> references
        preg_match_all('/<img[^>]+src=["\']([^"\']+)["\']/', $htmlContent, $imgMatches);
        foreach ($imgMatches[1] as $filename) {
            $mediaFiles[] = [
                'type' => 'image',
                'filename' => $filename,
            ];
        }

        return $mediaFiles;
    }

    public function getMediaPath(string $filename): ?string
    {
        // Find the numbered file in media map
        $numberedFile = array_search($filename, $this->mediaMap);

        if ($numberedFile === false) {
            // Try direct filename
            $mediaFile = $this->tempDir . '/' . $filename;
        } else {
            $mediaFile = $this->tempDir . '/' . $numberedFile;
        }

        return file_exists($mediaFile) ? $mediaFile : null;
    }

    public function copyMediaToStorage(string $sourceFile, int $userId): array
    {
        if (!file_exists($sourceFile)) {
            throw new \Exception("Media file not found: {$sourceFile}");
        }

        $extension = pathinfo($sourceFile, PATHINFO_EXTENSION);
        $uuid = Str::uuid();
        $filename = $uuid . '.' . $extension;
        $storagePath = "media/{$userId}/{$filename}";

        $destinationPath = storage_path('app/public/' . $storagePath);
        $destinationDir = dirname($destinationPath);

        if (!is_dir($destinationDir)) {
            mkdir($destinationDir, 0755, true);
        }

        copy($sourceFile, $destinationPath);

        return [
            'file_path' => $storagePath,
            'file_name' => basename($sourceFile),
            'file_size' => filesize($sourceFile),
            'mime_type' => mime_content_type($sourceFile),
        ];
    }

    public function cleanup(): void
    {
        if ($this->db) {
            $this->db = null;
        }

        if (is_dir($this->tempDir)) {
            $this->deleteDirectory($this->tempDir);
        }

        if (file_exists($this->apkgPath)) {
            unlink($this->apkgPath);
        }
    }

    private function deleteDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $items = scandir($dir);
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $dir . '/' . $item;
            if (is_dir($path)) {
                $this->deleteDirectory($path);
            } else {
                unlink($path);
            }
        }

        rmdir($dir);
    }

    public function getTempDir(): string
    {
        return $this->tempDir;
    }
}

