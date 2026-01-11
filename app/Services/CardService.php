<?php

namespace App\Services;

use App\Models\Card;
use App\Models\Deck;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CardService
{
    public function __construct(
        private readonly CardMediaService $cardMediaService
    ) {}

    /**
     * Get paginated cards for a specific deck.
     */
    public function getCards(Deck $deck, int $perPage = 15): LengthAwarePaginator
    {
        return $deck->cards()
            ->with(['media', 'tags', 'cardState'])
            ->latest()
            ->paginate($perPage);
    }

    /**
     * Get a single card by ID.
     */
    public function getCard(int $cardId, int $deckId): ?Card
    {
        return Card::where('id', $cardId)
            ->where('deck_id', $deckId)
            ->with(['media', 'tags', 'cardState'])
            ->first();
    }

    /**
     * Create a new card in a deck.
     */
    public function createCard(Deck $deck, int $userId, array $data): Card
    {
        return DB::transaction(function () use ($deck, $userId, $data) {
            // Create the card
            $card = Card::create([
                'deck_id' => $deck->id,
                'user_id' => $userId,
                'front' => $data['front'],
                'back' => $data['back'],
                'hint' => $data['hint'] ?? null,
                'metadata' => $data['metadata'] ?? null,
                'external_id' => $data['external_id'] ?? null,
                'card_type' => $data['card_type'] ?? null,
            ]);

            // Create media if provided (using temp filenames)
            if (!empty($data['media'])) {
                foreach ($data['media'] as $index => $mediaData) {
                    $this->cardMediaService->createMediaFromTemp(
                        card: $card,
                        tempFilename: $mediaData['filename'],
                        mediaType: $mediaData['media_type'],
                        side: $mediaData['side'] ?? 'front',
                        position: $mediaData['position'] ?? $index
                    );
                }
            }

            // Attach tags if provided
            if (!empty($data['tag_ids'])) {
                $card->tags()->attach($data['tag_ids']);
            }

            // Load relationships
            $card->load(['media', 'tags']);

            Log::info('Card created successfully', [
                'card_id' => $card->id,
                'deck_id' => $deck->id,
                'user_id' => $userId,
            ]);

            return $card;
        });
    }

    /**
     * Update an existing card.
     */
    public function updateCard(Card $card, array $data): Card
    {
        return DB::transaction(function () use ($card, $data) {
            // Update card fields
            $updateData = [];
            if (isset($data['front'])) {
                $updateData['front'] = $data['front'];
            }
            if (isset($data['back'])) {
                $updateData['back'] = $data['back'];
            }
            if (array_key_exists('hint', $data)) {
                $updateData['hint'] = $data['hint'];
            }
            if (array_key_exists('metadata', $data)) {
                $updateData['metadata'] = $data['metadata'];
            }
            if (isset($data['external_id'])) {
                $updateData['external_id'] = $data['external_id'];
            }
            if (isset($data['card_type'])) {
                $updateData['card_type'] = $data['card_type'];
            }

            if (!empty($updateData)) {
                $card->update($updateData);
            }

            // Handle suspension via card_state
            if (isset($data['is_suspended'])) {
                $cardState = $card->cardState;
                if ($cardState) {
                    $cardState->update([
                        'is_suspended' => $data['is_suspended'],
                        'suspended_at' => $data['is_suspended'] ? now() : null,
                    ]);
                }
            }

            // Update tags if provided
            if (isset($data['tag_ids'])) {
                $card->tags()->sync($data['tag_ids']);
            }

            // Handle media updates if provided (using temp filenames)
            if (isset($data['media'])) {
                // Delete existing media if requested
                if ($data['replace_media'] ?? false) {
                    $this->cardMediaService->deleteCardMedia($card);
                }

                // Add new media
                foreach ($data['media'] as $index => $mediaData) {
                    $this->cardMediaService->createMediaFromTemp(
                        card: $card,
                        tempFilename: $mediaData['filename'],
                        mediaType: $mediaData['media_type'],
                        side: $mediaData['side'] ?? 'front',
                        position: $mediaData['position'] ?? $index
                    );
                }
            }

            // Reload relationships
            $card->load(['media', 'tags']);

            Log::info('Card updated successfully', [
                'card_id' => $card->id,
                'deck_id' => $card->deck_id,
            ]);

            return $card;
        });
    }

    /**
     * Delete a card.
     */
    public function deleteCard(Card $card): bool
    {
        return DB::transaction(function () use ($card) {
            // Soft delete the card (CardObserver will handle media cleanup)
            $card->delete();

            Log::info('Card deleted successfully', [
                'card_id' => $card->id,
                'deck_id' => $card->deck_id,
            ]);

            return true;
        });
    }

    /**
     * Toggle card suspension status (via card_state).
     */
    public function toggleSuspension(Card $card): Card
    {
        $cardState = $card->cardState;

        if (!$cardState) {
            // Create a card state if it doesn't exist
            $cardState = \App\Models\CardState::create([
                'card_id' => $card->id,
                'user_id' => auth()->id(),
                'stability' => 0,
                'difficulty' => 0,
                'elapsed_days' => 0,
                'scheduled_days' => 0,
                'reps' => 0,
                'lapses' => 0,
                'state' => 0,
                'due' => now(),
                'is_suspended' => true,
                'suspended_at' => now(),
            ]);
        } else {
            $newSuspendedState = !$cardState->is_suspended;
            $cardState->update([
                'is_suspended' => $newSuspendedState,
                'suspended_at' => $newSuspendedState ? now() : null,
            ]);
        }

        Log::info('Card suspension toggled', [
            'card_id' => $card->id,
            'is_suspended' => $cardState->is_suspended,
        ]);

        return $card->fresh(['media', 'tags', 'cardState']);
    }

    /**
     * Bulk delete cards.
     */
    public function bulkDelete(Deck $deck, array $cardIds): int
    {
        return DB::transaction(function () use ($deck, $cardIds) {
            // Ensure all cards belong to this deck
            $count = Card::whereIn('id', $cardIds)
                ->where('deck_id', $deck->id)
                ->delete();

            Log::info('Cards bulk deleted', [
                'deck_id' => $deck->id,
                'count' => $count,
            ]);

            return $count;
        });
    }
}

