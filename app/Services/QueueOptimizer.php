<?php

namespace App\Services;

use App\Models\Card;
use App\Models\CardState;
use App\Models\Deck;
use App\Models\User;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;

class QueueOptimizer
{
    private const CACHE_PREFIX = 'due_cards:';
    private const CACHE_TTL = 3600; // 1 hour

    /**
     * Get next due card from optimized queue
     */
    public function getNextCard(User $user, ?Deck $deck = null): ?Card
    {
        $cacheKey = $this->getCacheKey($user, $deck);

        try {
            // Try Redis first - get card ID with lowest score (earliest due date)
            $result = Redis::zpopmin($cacheKey);

            if ($result && is_array($result) && count($result) > 0) {
                $cardId = array_key_first($result);
                $card = Card::with(['cardState', 'deck'])->find($cardId);

                if ($card) {
                    return $card;
                }
            }
        } catch (\Exception $e) {
            Log::warning('Redis queue fetch failed, falling back to database', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }

        // Fallback to database and rebuild queue
        return $this->rebuildQueueAndGetNext($user, $deck);
    }

    /**
     * Pre-calculate and cache due cards for user
     */
    public function buildDailyQueue(User $user): void
    {
        try {
            $dueCards = CardState::where('user_id', $user->id)
                ->where('due', '<=', now()->addDay()) // Include cards due in next 24 hours
                ->where('is_suspended', false)
                ->with('card')
                ->orderBy('due')
                ->get();

            $cacheKey = $this->getCacheKey($user);

            // Clear existing queue
            Redis::del($cacheKey);

            // Store in Redis sorted set (score = due timestamp)
            $members = [];
            foreach ($dueCards as $state) {
                $members[$state->card_id] = $state->due->timestamp;
            }

            if (!empty($members)) {
                Redis::zadd($cacheKey, ...$this->flattenForZadd($members));
                Redis::expire($cacheKey, self::CACHE_TTL);
            }

            Log::info('Queue built successfully', [
                'user_id' => $user->id,
                'cards_count' => count($members),
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to build queue', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Update queue after review
     */
    public function updateQueue(User $user, Card $card): void
    {
        try {
            $cacheKey = $this->getCacheKey($user, $card->deck);

            // Remove card from queue
            Redis::zrem($cacheKey, $card->id);

            // If card is still due, re-add with new due date
            $state = $card->cardState;
            if ($state && $state->due <= now()->addDay()) {
                Redis::zadd($cacheKey, $state->due->timestamp, $card->id);
            }
        } catch (\Exception $e) {
            Log::warning('Failed to update queue', [
                'user_id' => $user->id,
                'card_id' => $card->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Clear queue cache for user
     */
    public function clearQueue(User $user, ?Deck $deck = null): void
    {
        try {
            $cacheKey = $this->getCacheKey($user, $deck);
            Redis::del($cacheKey);

            Log::info('Queue cleared', [
                'user_id' => $user->id,
                'deck_id' => $deck?->id,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to clear queue', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Get queue size
     */
    public function getQueueSize(User $user, ?Deck $deck = null): int
    {
        try {
            $cacheKey = $this->getCacheKey($user, $deck);
            return (int) Redis::zcard($cacheKey);
        } catch (\Exception $e) {
            Log::warning('Failed to get queue size', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
            return 0;
        }
    }

    /**
     * Rebuild queue and get next card (fallback)
     */
    private function rebuildQueueAndGetNext(User $user, ?Deck $deck = null): ?Card
    {
        $this->buildDailyQueue($user);

        // Try to get from rebuilt queue
        if ($deck) {
            return $this->getNextCard($user, $deck);
        }

        // Direct database query as last resort
        return Card::where('user_id', $user->id)
            ->whereHas('cardState', function ($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->where('due', '<=', now())
                  ->where('is_suspended', false);
            })
            ->with(['cardState', 'deck'])
            ->orderBy('created_at')
            ->first();
    }

    /**
     * Get cache key for user/deck
     */
    private function getCacheKey(User $user, ?Deck $deck = null): string
    {
        $key = self::CACHE_PREFIX . $user->id;

        if ($deck) {
            $key .= ':deck:' . $deck->id;
        }

        return $key;
    }

    /**
     * Flatten members array for zadd command
     */
    private function flattenForZadd(array $members): array
    {
        $flattened = [];
        foreach ($members as $member => $score) {
            $flattened[] = $score;
            $flattened[] = $member;
        }
        return $flattened;
    }
}

