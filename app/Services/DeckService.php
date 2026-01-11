<?php

namespace App\Services;

use App\Models\Card;
use App\Models\Deck;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class DeckService
{
    public function __construct(
        private readonly CardMediaService $cardMediaService,
        private readonly TempUploadService $tempUploadService
    ) {}

    /**
     * Get paginated decks for a user with search and filters.
     */
    public function getUserDecks(int $userId, int $perPage = 15, array $filters = []): LengthAwarePaginator
    {
        $query = Deck::where('user_id', $userId)
            ->whereNull('parent_id');  // Only return top-level decks

        // Search by name, description, or tag name (case-insensitive)
        if (!empty($filters['search'])) {
            $search = strtolower($filters['search']);
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(name) like ?', ["%{$search}%"])
                    ->orWhereRaw('LOWER(description) like ?', ["%{$search}%"])
                    ->orWhereHas('tags', function ($tagQuery) use ($search) {
                        $tagQuery->whereRaw('LOWER(name) like ?', ["%{$search}%"]);
                    });
            });
        }

        // Filter by created date range
        if (!empty($filters['created_from'])) {
            $query->whereDate('created_at', '>=', $filters['created_from']);
        }
        if (!empty($filters['created_to'])) {
            $query->whereDate('created_at', '<=', $filters['created_to']);
        }

        // Filter by number of cards
        if (!empty($filters['min_cards'])) {
            $query->has('cards', '>=', (int) $filters['min_cards']);
        }
        if (!empty($filters['max_cards'])) {
            $query->has('cards', '<=', (int) $filters['max_cards']);
        }

        // Filter by specific tags
        if (!empty($filters['tags'])) {
            $tagIds = is_array($filters['tags'])
                ? $filters['tags']
                : explode(',', $filters['tags']);
            $query->whereHas('tags', function ($tagQuery) use ($tagIds) {
                $tagQuery->whereIn('tags.id', $tagIds);
            });
        }

        // Filter by studied status
        if ($filters['studied'] !== null) {
            if ($filters['studied']) {
                // Has been studied
                $query->whereHas('studySessions', function ($sessionQuery) use ($userId) {
                    $sessionQuery->where('user_id', $userId);
                });
            } else {
                // Never studied
                $query->whereDoesntHave('studySessions', function ($sessionQuery) use ($userId) {
                    $sessionQuery->where('user_id', $userId);
                });
            }
        }

        // Filter by last studied date range
        if (!empty($filters['last_studied_from']) || !empty($filters['last_studied_to'])) {
            $query->whereHas('studySessions', function ($sessionQuery) use ($userId, $filters) {
                $sessionQuery->where('user_id', $userId);
                if (!empty($filters['last_studied_from'])) {
                    $sessionQuery->whereDate('session_date', '>=', $filters['last_studied_from']);
                }
                if (!empty($filters['last_studied_to'])) {
                    $sessionQuery->whereDate('session_date', '<=', $filters['last_studied_to']);
                }
            });
        }

        return $query->with([
            'children' => function ($q) {
                $q->with(['tags', 'statistics', 'latestStudySession'])
                    ->withCount('cards');
            },
            'children.children' => function ($q) {
                $q->with(['tags', 'statistics', 'latestStudySession'])
                    ->withCount('cards');
            },
            'tags',
            'statistics',
            'latestStudySession'
        ])
            ->withCount(['cards', 'children'])
            ->latest()
            ->paginate($perPage);
    }

    /**
     * Get a single deck by ID for a specific user.
     * Includes all cards with media for detailed deck view.
     */
    public function getDeck(int $deckId, int $userId): ?Deck
    {
        return Deck::where('id', $deckId)
            ->where('user_id', $userId)
            ->with([
                'cards.media',
                'cards.tags',
                'parent',
                'children' => function ($q) {
                    $q->with(['tags', 'statistics', 'latestStudySession'])
                        ->withCount('cards');
                },
                'tags',
                'statistics',
                'latestStudySession'
            ])
            ->withCount('cards')
            ->first();
    }

    /**
     * Create a new deck with cards and media.
     */
    public function createDeck(int $userId, array $data): Deck
    {
        return DB::transaction(function () use ($userId, $data) {
            // Create the deck
            $deck = Deck::create([
                'user_id' => $userId,
                'parent_id' => $data['parent_id'] ?? null,
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
            ]);

            // Handle cover image from temp storage
            if (!empty($data['cover'])) {
                $coverPath = $this->moveCoverFromTemp($deck, $data['cover']);
                $deck->update(['cover_path' => $coverPath]);
            }

            // Attach tags if provided
            if (!empty($data['tag_ids'])) {
                $deck->tags()->attach($data['tag_ids']);
            }

            // Create cards if provided
            if (!empty($data['cards'])) {
                $this->createCardsForDeck($deck, $userId, $data['cards']);
            }

            // Load relationships
            $deck->load(['cards.media', 'parent', 'children', 'tags', 'statistics', 'latestStudySession']);
            $deck->loadCount('cards');

            Log::info('Deck created successfully', [
                'deck_id' => $deck->id,
                'user_id' => $userId,
                'cards_count' => count($data['cards'] ?? []),
                'has_cover' => !empty($data['cover']),
            ]);

            return $deck;
        });
    }

    /**
     * Update an existing deck.
     */
    public function updateDeck(int $deckId, int $userId, array $data): ?Deck
    {
        $deck = $this->getDeck($deckId, $userId);

        if (!$deck) {
            return null;
        }

        return DB::transaction(function () use ($deck, $userId, $data) {
            // Update deck details
            $updateData = [
                'parent_id' => $data['parent_id'] ?? $deck->parent_id,
                'name' => $data['name'],
                'description' => $data['description'] ?? $deck->description,
            ];

            // Handle cover image from temp storage
            if (!empty($data['cover'])) {
                // Delete old cover if exists
                if ($deck->cover_path) {
                    $this->deleteCoverFile($deck->cover_path);
                }
                $updateData['cover_path'] = $this->moveCoverFromTemp($deck, $data['cover']);
            }

            $deck->update($updateData);

            // Update tags if provided
            if (isset($data['tag_ids'])) {
                $deck->tags()->sync($data['tag_ids']);
            }

            // If cards are provided, replace existing cards
            if (isset($data['cards'])) {
                // Delete existing cards (cascade will handle media)
                $deck->cards()->delete();

                // Create new cards
                if (!empty($data['cards'])) {
                    $this->createCardsForDeck($deck, $userId, $data['cards']);
                }
            }

            // Reload relationships
            $deck->load(['cards.media', 'parent', 'children', 'tags', 'statistics', 'latestStudySession']);
            $deck->loadCount('cards');

            Log::info('Deck updated successfully', [
                'deck_id' => $deck->id,
                'user_id' => $userId,
            ]);

            return $deck;
        });
    }

    /**
     * Delete a deck.
     */
    public function deleteDeck(int $deckId, int $userId): bool
    {
        $deck = $this->getDeck($deckId, $userId);

        if (!$deck) {
            return false;
        }

        return DB::transaction(function () use ($deck) {
            // Delete cover file if exists
            if ($deck->cover_path) {
                $this->deleteCoverFile($deck->cover_path);
            }

            // Delete all media files associated with cards
            foreach ($deck->cards as $card) {
                foreach ($card->media as $media) {
                    $this->cardMediaService->deleteMediaFile($media->file_path);
                }
            }

            // Delete the deck (cascade will handle cards and media records)
            $deck->delete();

            Log::info('Deck deleted successfully', ['deck_id' => $deck->id]);

            return true;
        });
    }

    /**
     * Create cards for a deck.
     */
    private function createCardsForDeck(Deck $deck, int $userId, array $cardsData): void
    {
        foreach ($cardsData as $cardData) {
            $card = Card::create([
                'deck_id' => $deck->id,
                'user_id' => $userId,
                'front' => $cardData['front'],
                'back' => $cardData['back'],
                'hint' => $cardData['hint'] ?? null,
                'metadata' => $cardData['metadata'] ?? null,
                'external_id' => $cardData['external_id'] ?? null,
                'card_type' => $cardData['card_type'] ?? null,
            ]);

            // Create media if provided (using temp filenames)
            if (!empty($cardData['media'])) {
                foreach ($cardData['media'] as $index => $mediaData) {
                    $this->cardMediaService->createMediaFromTemp(
                        card: $card,
                        tempFilename: $mediaData['filename'],
                        mediaType: $mediaData['media_type'],
                        side: $mediaData['side'] ?? 'front',
                        position: $mediaData['position'] ?? $index
                    );
                }
            }
        }
    }

    /**
     * Move cover from temp storage to permanent location.
     */
    private function moveCoverFromTemp(Deck $deck, string $tempFilename): string
    {
        $destinationPath = "decks/{$deck->id}/covers/{$tempFilename}";

        return $this->tempUploadService->moveFromTemp($tempFilename, $destinationPath);
    }

    /**
     * Delete a cover file from storage.
     */
    private function deleteCoverFile(string $filePath): bool
    {
        if (Storage::disk('public')->exists($filePath)) {
            return Storage::disk('public')->delete($filePath);
        }

        return false;
    }
}
