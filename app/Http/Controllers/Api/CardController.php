<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCardRequest;
use App\Http\Requests\UpdateCardRequest;
use App\Http\Resources\CardResource;
use App\Models\Card;
use App\Models\Deck;
use App\Services\CardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CardController extends Controller
{
    public function __construct(
        private readonly CardService $cardService
    ) {}

    /**
     * Display a listing of cards for a specific deck.
     */
    public function index(Request $request, Deck $deck): JsonResponse
    {
        $user = $request->user();

        if ($deck->user_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $cards = $this->cardService->getCards(
            deck: $deck,
            perPage: $request->input('per_page', 15)
        );

        return response()->json([
            'success' => true,
            'data' => CardResource::collection($cards->items()),
            'meta' => [
                'current_page' => $cards->currentPage(),
                'last_page' => $cards->lastPage(),
                'per_page' => $cards->perPage(),
                'total' => $cards->total(),
            ],
        ]);
    }

    /**
     * Store a newly created card in a deck.
     */
    public function store(StoreCardRequest $request, Deck $deck): JsonResponse
    {
        $user = $request->user();

        if ($deck->user_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $card = $this->cardService->createCard(
            deck: $deck,
            userId: $user->id,
            data: $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Card created successfully',
            'data' => new CardResource($card),
        ], 201);
    }

    /**
     * Display the specified card.
     */
    public function show(Request $request, Deck $deck, Card $card): JsonResponse
    {
        $user = $request->user();

        if ($deck->user_id !== $user->id || $card->deck_id !== $deck->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $card = $this->cardService->getCard(
            cardId: $card->id,
            deckId: $deck->id
        );

        return response()->json([
            'success' => true,
            'data' => new CardResource($card),
        ]);
    }

    /**
     * Update the specified card.
     */
    public function update(UpdateCardRequest $request, Deck $deck, Card $card): JsonResponse
    {
        $user = $request->user();

        if ($deck->user_id !== $user->id || $card->deck_id !== $deck->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $updatedCard = $this->cardService->updateCard(
            card: $card,
            data: $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Card updated successfully',
            'data' => new CardResource($updatedCard),
        ]);
    }

    /**
     * Remove the specified card.
     */
    public function destroy(Request $request, Deck $deck, Card $card): JsonResponse
    {
        $user = $request->user();

        if ($deck->user_id !== $user->id || $card->deck_id !== $deck->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $this->cardService->deleteCard($card);

        return response()->json([
            'success' => true,
            'message' => 'Card deleted successfully',
        ]);
    }

    /**
     * Suspend or unsuspend a card.
     */
    public function toggleSuspend(Request $request, Deck $deck, Card $card): JsonResponse
    {
        $user = $request->user();

        if ($deck->user_id !== $user->id || $card->deck_id !== $deck->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $updatedCard = $this->cardService->toggleSuspension($card);

        return response()->json([
            'success' => true,
            'message' => $updatedCard->cardState?->is_suspended ? 'Card suspended' : 'Card unsuspended',
            'data' => new CardResource($updatedCard),
        ]);
    }

    /**
     * Bulk delete cards.
     */
    public function bulkDestroy(Request $request, Deck $deck): JsonResponse
    {
        $user = $request->user();

        if ($deck->user_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $request->validate([
            'card_ids' => ['required', 'array', 'min:1'],
            'card_ids.*' => ['required', 'integer', 'exists:cards,id'],
        ]);

        $count = $this->cardService->bulkDelete(
            deck: $deck,
            cardIds: $request->input('card_ids')
        );

        return response()->json([
            'success' => true,
            'message' => "{$count} card(s) deleted successfully",
            'deleted_count' => $count,
        ]);
    }
}
