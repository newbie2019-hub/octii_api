<?php

namespace App\Jobs;

use App\Models\Card;
use App\Models\CardMedia;
use App\Models\Deck;
use App\Models\Import;
use App\Services\DeckParser;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ImportDeckJob implements ShouldQueue
{
    use Queueable;

    public $tries = 3;
    public $timeout = 3600; // 1 hour

    /**
     * Create a new job instance.
     */
    public function __construct(
        public int $importId
    ) {
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $import = Import::findOrFail($this->importId);

        try {
            $import->update([
                'status' => 'processing',
                'started_at' => now(),
            ]);

            $parser = new DeckParser($import->file_path);

            // Extract archive
            $parser->extract();

            // Connect to SQLite database
            $parser->connectDatabase();

            // Parse and create decks
            $deckMapping = $this->importDecks($parser, $import->user_id);

            // Parse and create cards with media
            $this->importCards($parser, $import, $deckMapping);

            // Cleanup
            $parser->cleanup();

            $import->update([
                'status' => 'completed',
                'progress' => 100,
                'completed_at' => now(),
            ]);

        } catch (\Exception $e) {
            Log::error('Import failed', [
                'import_id' => $this->importId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $import->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'completed_at' => now(),
            ]);

            throw $e;
        }
    }

    private function importDecks(DeckParser $parser, int $userId): array
    {
        $decks = $parser->getDecks();
        $deckMapping = [];

        foreach ($decks as $deckData) {
            $name = $deckData['name'];
            $parentId = null;

            // Handle deck hierarchy (e.g., "Parent::Child")
            if (str_contains($name, '::')) {
                $parts = explode('::', $name);
                $deckName = array_pop($parts);
                $parentName = implode('::', $parts);

                // Find or create parent deck
                $parent = Deck::where('user_id', $userId)
                    ->where('name', $parentName)
                    ->first();

                if ($parent) {
                    $parentId = $parent->id;
                }
            } else {
                $deckName = $name;
            }

            $deck = Deck::create([
                'user_id' => $userId,
                'parent_id' => $parentId,
                'name' => $deckName,
                'description' => $deckData['description'] ?? null,
            ]);

            $deckMapping[$deckData['id']] = $deck->id;
        }

        return $deckMapping;
    }

    private function importCards(DeckParser $parser, Import $import, array $deckMapping): void
    {
        $cardCount = 0;
        $importedCount = 0;

        // First pass: count total cards
        foreach ($parser->getCards() as $cardData) {
            $cardCount++;
        }

        $import->update(['total_cards' => $cardCount]);

        // Reconnect to database for second pass
        $parser->connectDatabase();

        // Second pass: import cards
        foreach ($parser->getCards() as $cardData) {
            $deckId = $deckMapping[$cardData['deck_id']] ?? null;

            if (!$deckId) {
                // Create default deck if mapping not found
                $defaultDeck = Deck::firstOrCreate(
                    [
                        'user_id' => $import->user_id,
                        'name' => 'Imported',
                        'parent_id' => null,
                    ]
                );
                $deckId = $defaultDeck->id;
            }

            try {
                DB::transaction(function () use ($cardData, $deckId, $import, $parser) {
                    // Create card
                    $card = Card::create([
                        'deck_id' => $deckId,
                        'user_id' => $import->user_id,
                        'front' => $cardData['front'],
                        'back' => $cardData['back'],
                        'external_id' => $cardData['external_id'],
                        'card_type' => $cardData['card_type'],
                    ]);

                    // Process media in front
                    $this->processCardMedia($card, $cardData['front'], 'front', $parser, $import->user_id);

                    // Process media in back
                    $this->processCardMedia($card, $cardData['back'], 'back', $parser, $import->user_id);
                });

                $importedCount++;
            } catch (\Exception $e) {
                Log::error('Failed to import card', [
                    'import_id' => $import->id,
                    'card_data' => $cardData,
                    'deck_id' => $deckId,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
                // Continue with next card instead of failing the entire import
            }

            // Update progress every 50 cards
            if ($importedCount % 50 === 0) {
                $progress = (int) (($importedCount / $cardCount) * 100);
                $import->update([
                    'progress' => $progress,
                    'imported_cards' => $importedCount,
                ]);
            }
        }

        // Final update
        $import->update(['imported_cards' => $importedCount]);
    }

    private function processCardMedia(Card $card, string $content, string $side, DeckParser $parser, int $userId): void
    {
        $mediaFiles = $parser->extractMedia($content);

        foreach ($mediaFiles as $index => $mediaData) {
            $mediaPath = $parser->getMediaPath($mediaData['filename']);

            if (!$mediaPath) {
                continue;
            }

            try {
                $storedMedia = $parser->copyMediaToStorage($mediaPath, $userId);

                CardMedia::create([
                    'card_id' => $card->id,
                    'media_type' => $mediaData['type'],
                    'file_path' => $storedMedia['file_path'],
                    'file_name' => $storedMedia['file_name'],
                    'file_size' => $storedMedia['file_size'],
                    'mime_type' => $storedMedia['mime_type'],
                    'side' => $side,
                    'position' => $index,
                ]);
            } catch (\Exception $e) {
                Log::warning('Failed to process media', [
                    'card_id' => $card->id,
                    'filename' => $mediaData['filename'],
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
