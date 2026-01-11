<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDeckRequest;
use App\Http\Resources\DeckResource;
use App\Services\DeckService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeckController extends Controller
{
    public function __construct(
        private readonly DeckService $deckService
    ) {}

    /**
     * Display a listing of the decks.
     *
     * Supports search and filters:
     * - search: Search by deck name, description, or tag name
     * - created_from: Filter by created date (start)
     * - created_to: Filter by created date (end)
     * - min_cards: Filter by minimum number of cards
     * - max_cards: Filter by maximum number of cards
     * - tags: Filter by tag IDs (comma-separated or array)
     * - studied: Filter by study status (true = studied, false = never studied)
     * - last_studied_from: Filter by last studied date (start)
     * - last_studied_to: Filter by last studied date (end)
     */
    public function index(Request $request): JsonResponse
    {
        $filters = [
            'search' => $request->input('search'),
            'created_from' => $request->input('created_from'),
            'created_to' => $request->input('created_to'),
            'min_cards' => $request->input('min_cards'),
            'max_cards' => $request->input('max_cards'),
            'tags' => $request->input('tags'),
            'studied' => $request->has('studied') ? filter_var($request->input('studied'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) : null,
            'last_studied_from' => $request->input('last_studied_from'),
            'last_studied_to' => $request->input('last_studied_to'),
        ];

        $decks = $this->deckService->getUserDecks(
            userId: $request->user()->id,
            perPage: $request->input('per_page', 15),
            filters: $filters
        );

        return response()->json([
            'success' => true,
            'data' => DeckResource::collection($decks->items()),
            'meta' => [
                'current_page' => $decks->currentPage(),
                'last_page' => $decks->lastPage(),
                'per_page' => $decks->perPage(),
                'total' => $decks->total(),
            ],
        ]);
    }

    /**
     * Store a newly created deck with cards and media.
     */
    public function store(StoreDeckRequest $request): JsonResponse
    {
        $deck = $this->deckService->createDeck(
            userId: $request->user()->id,
            data: $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Deck created successfully',
            'data' => new DeckResource($deck),
        ], 201);
    }

    /**
     * Display the specified deck.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $deck = $this->deckService->getDeck(
            deckId: $id,
            userId: $request->user()->id
        );

        if (!$deck) {
            return response()->json([
                'success' => false,
                'message' => 'Deck not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => new DeckResource($deck),
        ]);
    }

    /**
     * Update the specified deck.
     */
    public function update(StoreDeckRequest $request, int $id): JsonResponse
    {
        $deck = $this->deckService->updateDeck(
            deckId: $id,
            userId: $request->user()->id,
            data: $request->validated()
        );

        if (!$deck) {
            return response()->json([
                'success' => false,
                'message' => 'Deck not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Deck updated successfully',
            'data' => new DeckResource($deck),
        ]);
    }

    /**
     * Remove the specified deck.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $deleted = $this->deckService->deleteDeck(
            deckId: $id,
            userId: $request->user()->id
        );

        if (!$deleted) {
            return response()->json([
                'success' => false,
                'message' => 'Deck not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Deck deleted successfully',
        ]);
    }
}

