<?php

namespace App\Services;

use App\Models\Card;
use App\Models\CardState;
use App\Models\Deck;
use App\Models\ReviewLog;
use App\Models\StudySession;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReviewService
{
    public function __construct(
        private FSRS6Scheduler $scheduler,
        private ?LeechDetector $leechDetector = null,
        private ?QueueOptimizer $queueOptimizer = null,
        private ?FocusHeatmapService $heatmapService = null
    ) {
        // Dependencies are optional to allow gradual implementation
    }

    /**
     * Submit a card review with full error handling and transactions
     *
     * @param Card $card
     * @param User $user
     * @param int $rating 1=Again, 2=Hard, 3=Good, 4=Easy
     * @param int $durationMs Duration in milliseconds
     * @return CardState
     * @throws \InvalidArgumentException
     * @throws \RuntimeException
     */
    public function submitReview(
        Card $card,
        User $user,
        int $rating,
        int $durationMs
    ): CardState {
        // Validate rating
        if (!in_array($rating, [1, 2, 3, 4])) {
            throw new \InvalidArgumentException("Rating must be between 1 and 4. Got: {$rating}");
        }

        // Validate card ownership
        if ($card->user_id !== $user->id) {
            throw new \RuntimeException("User does not own this card");
        }

        // Check if card is suspended (via card_state)
        $cardState = CardState::where('card_id', $card->id)
            ->where('user_id', $user->id)
            ->first();

        if ($cardState && $cardState->is_suspended) {
            throw new \RuntimeException("Cannot review suspended card");
        }

        return DB::transaction(function () use ($card, $user, $rating, $durationMs) {
            try {
                // Get or create card state
                $currentState = CardState::firstOrCreate(
                    [
                        'card_id' => $card->id,
                        'user_id' => $user->id,
                    ],
                    $this->scheduler->initializeCard()
                );

                // Store state before review
                $stateBefore = $currentState->state;
                $stabilityBefore = $currentState->stability;
                $difficultyBefore = $currentState->difficulty;

                // Get FSRS parameters
                $params = $this->getFsrsParameters($user, $card->deck);

                // Calculate next state via FSRS-6
                $nextStateData = $this->scheduler->nextState($currentState, $rating, $params);

                // Update card state
                $currentState->update($nextStateData);

                // Create review log
                ReviewLog::create([
                    'user_id' => $user->id,
                    'card_id' => $card->id,
                    'card_state_id' => $currentState->id,
                    'rating' => $rating,
                    'review_duration_ms' => $durationMs,
                    'state_before' => $stateBefore,
                    'state_after' => $currentState->state,
                    'stability_before' => $stabilityBefore,
                    'stability_after' => $currentState->stability,
                    'difficulty_before' => $difficultyBefore,
                    'difficulty_after' => $currentState->difficulty,
                    'reviewed_at' => now(),
                ]);

                // Check for leech if rating is Again
                if ($rating === 1 && $this->leechDetector) {
                    $this->leechDetector->checkForLeech($card, $user);
                }

                // Update queue if optimizer is available
                if ($this->queueOptimizer) {
                    $this->queueOptimizer->updateQueue($user, $card);
                }

                // Update study session
                $this->updateStudySession($user, $card->deck, $rating);

                // Track hourly metrics for heatmap
                if ($this->heatmapService) {
                    $this->heatmapService->trackReview($user, $rating, $durationMs);
                }

                Log::info('Review submitted successfully', [
                    'card_id' => $card->id,
                    'user_id' => $user->id,
                    'rating' => $rating,
                    'new_stability' => $currentState->stability,
                ]);

                return $currentState->fresh();

            } catch (\Exception $e) {
                Log::error('Review submission failed', [
                    'card_id' => $card->id,
                    'user_id' => $user->id,
                    'rating' => $rating,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
                throw new \RuntimeException("Failed to submit review: " . $e->getMessage(), 0, $e);
            }
        });
    }

    /**
     * Get next card due for review in a deck
     *
     * @param Deck $deck
     * @param User $user
     * @param array|null $tagFilter Array of tag names to filter by
     * @param int|null $sessionLimit Maximum cards for this session (null = unlimited)
     * @param int $cardsStudiedInSession Number of cards already studied in this session
     * @return Card|null
     */
    public function getNextCard(
        Deck $deck,
        User $user,
        ?array $tagFilter = null,
        ?int $sessionLimit = null,
        int $cardsStudiedInSession = 0
    ): ?Card {
        // Check if session limit reached
        if ($sessionLimit !== null && $cardsStudiedInSession >= $sessionLimit) {
            return null;
        }

        $query = Card::where('deck_id', $deck->id)
            ->where('user_id', $user->id)
            ->notSuspended($user)
            ->with(['cardState' => function ($q) use ($user) {
                $q->where('user_id', $user->id);
            }]);

        // Apply tag filter if provided
        if ($tagFilter) {
            $query->whereHas('tags', function ($q) use ($tagFilter) {
                $q->whereIn('name', $tagFilter);
            });
        }

        // Get cards due for review or new cards
        $query->where(function ($q) use ($user) {
            // Cards with due date in the past
            $q->whereHas('cardState', function ($sq) use ($user) {
                $sq->where('user_id', $user->id)
                   ->where('due', '<=', now());
            })
            // Or new cards (no state yet)
            ->orWhereDoesntHave('cardState', function ($sq) use ($user) {
                $sq->where('user_id', $user->id);
            });
        });

        // Order by priority: due cards first (by due date), then new cards (random)
        // Using COALESCE to handle the subquery returning NULL for new cards
        $card = $query->orderByRaw('
            CASE
                WHEN EXISTS (
                    SELECT 1 FROM card_states
                    WHERE card_states.card_id = cards.id
                    AND card_states.user_id = ?
                    AND card_states.due <= ?
                ) THEN 0
                ELSE 1
            END
        ', [$user->id, now()])
        ->orderByRaw('
            COALESCE(
                (
                    SELECT card_states.due
                    FROM card_states
                    WHERE card_states.card_id = cards.id
                    AND card_states.user_id = ?
                    LIMIT 1
                ),
                ?::timestamp
            ) ASC
        ', [$user->id, now()->addYears(100)])
        ->inRandomOrder()  // Randomize cards with same priority
        ->first();

        return $card;
    }

    /**
     * Get count of cards available for review (due + new cards)
     *
     * @param Deck $deck
     * @param User $user
     * @param array|null $tagFilter
     * @return array ['due' => int, 'new' => int, 'total' => int]
     */
    public function getAvailableCardsCount(Deck $deck, User $user, ?array $tagFilter = null): array
    {
        $baseQuery = Card::where('deck_id', $deck->id)
            ->where('user_id', $user->id)
            ->notSuspended($user);

        // Apply tag filter if provided
        if ($tagFilter) {
            $baseQuery->whereHas('tags', function ($q) use ($tagFilter) {
                $q->whereIn('name', $tagFilter);
            });
        }

        // Count due cards
        $dueCount = (clone $baseQuery)
            ->whereHas('cardState', function ($q) use ($user) {
                $q->where('user_id', $user->id)
                   ->where('due', '<=', now());
            })
            ->count();

        // Count new cards (no state yet)
        $newCount = (clone $baseQuery)
            ->whereDoesntHave('cardState', function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->count();

        return [
            'due' => $dueCount,
            'new' => $newCount,
            'total' => $dueCount + $newCount,
        ];
    }

    /**
     * Get all due cards for user
     */
    public function getDueCards(User $user, ?int $deckId = null): Collection
    {
        $query = Card::where('user_id', $user->id)
            ->with(['cardState' => function ($q) use ($user) {
                $q->where('user_id', $user->id);
            }]);

        if ($deckId) {
            $query->where('deck_id', $deckId);
        }

        return $query->whereHas('cardState', function ($q) use ($user) {
            $q->where('user_id', $user->id)
              ->where('due', '<=', now())
              ->where('is_suspended', false);
        })->get();
    }

    /**
     * Get review forecast for next N days
     */
    public function getForecast(User $user, int $days = 7): array
    {
        $forecast = [];
        $startDate = now()->startOfDay();

        for ($i = 0; $i < $days; $i++) {
            $date = $startDate->copy()->addDays($i);
            $nextDate = $date->copy()->addDay();

            $count = CardState::where('user_id', $user->id)
                ->whereBetween('due', [$date, $nextDate])
                ->count();

            $forecast[$date->toDateString()] = $count;
        }

        return $forecast;
    }

    /**
     * Get FSRS parameters for user/deck
     */
    private function getFsrsParameters(User $user, Deck $deck): array
    {
        // Check for deck preset first
        if ($deck->preset) {
            $preset = $deck->preset;
            return [
                'w' => $preset->fsrs_parameters ?? FSRS6Scheduler::getDefaultParameters()['w'],
                'request_retention' => $preset->request_retention ?? 0.9,
                'maximum_interval' => $preset->maximum_interval ?? 36500,
                'easy_bonus' => $preset->easy_bonus ?? 1.3,
                'hard_factor' => $preset->hard_factor ?? 1.2,
            ];
        }

        // Check for user settings
        if ($user->fsrsSettings) {
            $settings = $user->fsrsSettings;
            return [
                'w' => $settings->fsrs_parameters ?? FSRS6Scheduler::getDefaultParameters()['w'],
                'request_retention' => $settings->request_retention,
                'maximum_interval' => $settings->maximum_interval,
                'easy_bonus' => $settings->easy_bonus,
                'hard_factor' => $settings->hard_factor,
            ];
        }

        // Return defaults
        return FSRS6Scheduler::getDefaultParameters();
    }

    /**
     * Update study session for today
     */
    private function updateStudySession(User $user, Deck $deck, int $rating): void
    {
        $today = now($user->timezone ?? 'UTC')->toDateString();

        // Use DB facade for atomic upsert-like behavior
        $session = \Illuminate\Support\Facades\DB::table('study_sessions')
            ->where('user_id', $user->id)
            ->where('deck_id', $deck->id)
            ->where('session_date', $today)
            ->first();

        if ($session) {
            // Update existing session
            \Illuminate\Support\Facades\DB::table('study_sessions')
                ->where('id', $session->id)
                ->update([
                    'cards_studied' => $session->cards_studied + 1,
                    'correct_reviews' => $session->correct_reviews + ($rating >= 3 ? 1 : 0),
                    'incorrect_reviews' => $session->incorrect_reviews + ($rating < 3 ? 1 : 0),
                    'updated_at' => now(),
                ]);
        } else {
            // Create new session
            \Illuminate\Support\Facades\DB::table('study_sessions')->insert([
                'user_id' => $user->id,
                'deck_id' => $deck->id,
                'session_date' => $today,
                'cards_studied' => 1,
                'correct_reviews' => $rating >= 3 ? 1 : 0,
                'incorrect_reviews' => $rating < 3 ? 1 : 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}

