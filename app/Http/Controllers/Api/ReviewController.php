<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitReviewRequest;
use App\Models\Card;
use App\Models\Deck;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function __construct(
        private ReviewService $reviewService
    ) {}

    /**
     * Get next card due for review
     *
     * Query Parameters:
     * - tags: comma-separated tag names to filter by
     * - limit: max cards for this session (optional)
     * - studied: number of cards already studied in this session (default: 0)
     */
    public function getNextCard(Request $request, Deck $deck): JsonResponse
    {
        $user = $request->user();

        // Authorize
        if ($deck->user_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $tagFilter = $request->input('tags') ? explode(',', $request->input('tags')) : null;
        $sessionLimit = $request->input('limit') ? (int) $request->input('limit') : null;
        $cardsStudied = (int) $request->input('studied', 0);

        $card = $this->reviewService->getNextCard(
            $deck,
            $user,
            $tagFilter,
            $sessionLimit,
            $cardsStudied
        );

        if (!$card) {
            $message = $sessionLimit !== null && $cardsStudied >= $sessionLimit
                ? 'Session limit reached'
                : 'No cards due for review';

            return response()->json([
                'message' => $message,
                'card' => null,
                'session_complete' => $sessionLimit !== null && $cardsStudied >= $sessionLimit,
            ]);
        }

        return response()->json([
            'card' => [
                'id' => $card->id,
                'front' => $card->front,
                'back' => $card->back,
                'deck_id' => $card->deck_id,
                'deck_name' => $card->deck->name,
                'tags' => $card->tags->pluck('name'),
                'card_state' => $card->cardState ? [
                    'stability' => $card->cardState->stability,
                    'difficulty' => $card->cardState->difficulty,
                    'reps' => $card->cardState->reps,
                    'lapses' => $card->cardState->lapses,
                    'state' => $card->cardState->state,
                ] : null,
            ],
            'session_progress' => $sessionLimit !== null ? [
                'studied' => $cardsStudied,
                'limit' => $sessionLimit,
                'remaining' => $sessionLimit - $cardsStudied,
            ] : null,
        ]);
    }

    /**
     * Submit a card review
     */
    public function submitReview(SubmitReviewRequest $request, Card $card): JsonResponse
    {
        $user = $request->user();

        // Authorize
        if ($card->user_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        try {
            $cardState = $this->reviewService->submitReview(
                $card,
                $user,
                $request->input('rating'),
                $request->input('duration_ms')
            );

            return response()->json([
                'message' => 'Review submitted successfully',
                'card_state' => [
                    'stability' => $cardState->stability,
                    'difficulty' => $cardState->difficulty,
                    'scheduled_days' => $cardState->scheduled_days,
                    'due' => $cardState->due->toISOString(),
                    'state' => $cardState->state,
                    'reps' => $cardState->reps,
                    'lapses' => $cardState->lapses,
                ],
            ]);
        } catch (\RuntimeException $e) {
            return response()->json([
                'error' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Get preview intervals for all ratings
     */
    public function getIntervals(Request $request, Card $card): JsonResponse
    {
        $user = $request->user();

        if ($card->user_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $cardState = $card->cardState;

        if (!$cardState) {
            return response()->json(['error' => 'Card has no state'], 404);
        }

        $scheduler = app(\App\Services\FSRS6Scheduler::class);
        $intervals = $scheduler->getNextIntervals($cardState);

        return response()->json([
            'intervals' => $intervals,
        ]);
    }

    /**
     * Get due cards count for deck
     *
     * Query Parameters:
     * - tags: comma-separated tag names to filter by (optional)
     */
    public function getDueCount(Request $request, Deck $deck): JsonResponse
    {
        $user = $request->user();

        if ($deck->user_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $tagFilter = $request->input('tags') ? explode(',', $request->input('tags')) : null;
        $counts = $this->reviewService->getAvailableCardsCount($deck, $user, $tagFilter);

        return response()->json([
            'deck_id' => $deck->id,
            'due_count' => $counts['due'],
            'new_count' => $counts['new'],
            'total_available' => $counts['total'],
        ]);
    }

    /**
     * Get review forecast for next N days
     */
    public function getForecast(Request $request): JsonResponse
    {
        $user = $request->user();
        $days = $request->input('days', 7);

        $forecast = $this->reviewService->getForecast($user, $days);

        return response()->json([
            'forecast' => $forecast,
        ]);
    }
}
