<?php

use App\Models\Card;
use App\Models\Deck;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;

uses(RefreshDatabase::class);

describe('Study Session with Limits', function () {
    beforeEach(function () {
        $this->user = User::factory()->create();
        $this->token = $this->user->createToken('test-token')->plainTextToken;
        $this->deck = Deck::factory()->create(['user_id' => $this->user->id]);
    });

    test('can get available cards count including new cards', function () {
        // Create 10 new cards (no card_state)
        Card::factory()->count(10)->create([
            'deck_id' => $this->deck->id,
            'user_id' => $this->user->id,
        ]);

        $response = getJson("/api/decks/{$this->deck->id}/due", [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'deck_id' => $this->deck->id,
                'due_count' => 0,
                'new_count' => 10,
                'total_available' => 10,
            ]);
    });

    test('can study deck with all new cards using limit', function () {
        // Create 50 new cards
        Card::factory()->count(50)->create([
            'deck_id' => $this->deck->id,
            'user_id' => $this->user->id,
        ]);

        $sessionLimit = 20;
        $cardsStudied = 0;
        $cardsSeen = [];

        // Simulate studying 20 cards
        while ($cardsStudied < $sessionLimit) {
            $response = getJson("/api/decks/{$this->deck->id}/review/next?limit={$sessionLimit}&studied={$cardsStudied}", [
                'Authorization' => "Bearer {$this->token}",
            ]);

            $response->assertStatus(200);

            if ($response->json('card') === null) {
                break;
            }

            $card = $response->json('card');
            $cardsSeen[] = $card['id'];

            // Verify session progress
            if ($cardsStudied < $sessionLimit) {
                $response->assertJson([
                    'session_progress' => [
                        'studied' => $cardsStudied,
                        'limit' => $sessionLimit,
                        'remaining' => $sessionLimit - $cardsStudied,
                    ]
                ]);
            }

            // Submit review
            postJson("/api/cards/{$card['id']}/review", [
                'rating' => 3,
                'duration_ms' => 5000,
            ], [
                'Authorization' => "Bearer {$this->token}",
            ])->assertStatus(200);

            $cardsStudied++;
        }

        // Verify we studied exactly the limit
        expect($cardsStudied)->toBe($sessionLimit);
        expect(count($cardsSeen))->toBe($sessionLimit);

        // Verify cards are unique (no duplicates)
        expect(count(array_unique($cardsSeen)))->toBe($sessionLimit);
    });

    test('returns no cards when all are studied', function () {
        // Create 5 new cards
        $cards = Card::factory()->count(5)->create([
            'deck_id' => $this->deck->id,
            'user_id' => $this->user->id,
        ]);

        // Study all 5 cards
        foreach ($cards as $card) {
            postJson("/api/cards/{$card->id}/review", [
                'rating' => 3,
                'duration_ms' => 5000,
            ], [
                'Authorization' => "Bearer {$this->token}",
            ])->assertStatus(200);
        }

        // Try to get next card - should be none
        $response = getJson("/api/decks/{$this->deck->id}/review/next", [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'No cards due for review',
                'card' => null,
                'session_complete' => false,
            ]);
    });

    test('returns session limit reached when limit is hit', function () {
        // Create 50 new cards
        Card::factory()->count(50)->create([
            'deck_id' => $this->deck->id,
            'user_id' => $this->user->id,
        ]);

        $sessionLimit = 20;
        $cardsStudied = 20; // Already studied 20

        $response = getJson("/api/decks/{$this->deck->id}/review/next?limit={$sessionLimit}&studied={$cardsStudied}", [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Session limit reached',
                'card' => null,
                'session_complete' => true,
            ]);
    });

    test('new cards are returned in random order', function () {
        // Create 20 new cards
        Card::factory()->count(20)->create([
            'deck_id' => $this->deck->id,
            'user_id' => $this->user->id,
        ]);

        $firstRunOrder = [];

        // First run - get and review 10 cards
        for ($i = 0; $i < 10; $i++) {
            $response = getJson("/api/decks/{$this->deck->id}/review/next", [
                'Authorization' => "Bearer {$this->token}",
            ]);

            $response->assertStatus(200);

            if ($response->json('card')) {
                $firstRunOrder[] = $response->json('card.id');
                // Mark as reviewed with a future due date so they don't appear again
                postJson("/api/cards/{$response->json('card.id')}/review", [
                    'rating' => 3,
                    'duration_ms' => 5000,
                ], [
                    'Authorization' => "Bearer {$this->token}",
                ])->assertStatus(200);
            }
        }

        // Verify randomization by checking if cards are NOT in perfect sequential order
        // With 20 cards and random selection, it's statistically very unlikely to get
        // 10 cards in perfect sequential order
        $isSequential = true;
        for ($i = 1; $i < count($firstRunOrder); $i++) {
            if ($firstRunOrder[$i] != $firstRunOrder[$i-1] + 1) {
                $isSequential = false;
                break;
            }
        }

        // We got 10 cards
        expect(count($firstRunOrder))->toBe(10);

        // Cards are unique
        expect(count(array_unique($firstRunOrder)))->toBe(10);

        // Order is randomized (not sequential)
        // Note: There's a tiny chance this could fail if by random chance
        // we get sequential IDs, but it's extremely unlikely
        expect($isSequential)->toBeFalse();
    });

    test('works without limit parameter for unlimited session', function () {
        // Create 5 new cards
        Card::factory()->count(5)->create([
            'deck_id' => $this->deck->id,
            'user_id' => $this->user->id,
        ]);

        $cardsStudied = 0;

        // Study all cards without limit
        for ($i = 0; $i < 10; $i++) { // Safety limit for loop
            $response = getJson("/api/decks/{$this->deck->id}/review/next", [
                'Authorization' => "Bearer {$this->token}",
            ]);

            $response->assertStatus(200);

            if ($response->json('card') === null) {
                break;
            }

            // Should not have session_progress when no limit
            expect($response->json('session_progress'))->toBeNull();

            $card = $response->json('card');

            postJson("/api/cards/{$card['id']}/review", [
                'rating' => 3,
                'duration_ms' => 5000,
            ], [
                'Authorization' => "Bearer {$this->token}",
            ])->assertStatus(200);

            $cardsStudied++;
        }

        // Should have studied all 5 cards
        expect($cardsStudied)->toBe(5);
    });

    test('respects tag filter with new cards', function () {
        // Create or get tags
        $tagN5 = \App\Models\Tag::firstOrCreate(
            ['name' => 'JLPT N5', 'user_id' => $this->user->id],
            ['name' => 'JLPT N5', 'user_id' => $this->user->id]
        );
        $tagVerbs = \App\Models\Tag::firstOrCreate(
            ['name' => 'Verbs', 'user_id' => $this->user->id],
            ['name' => 'Verbs', 'user_id' => $this->user->id]
        );

        // Create cards with different tags
        $card1 = Card::factory()->create([
            'deck_id' => $this->deck->id,
            'user_id' => $this->user->id,
        ]);
        $card1->tags()->attach($tagN5->id);

        $card2 = Card::factory()->create([
            'deck_id' => $this->deck->id,
            'user_id' => $this->user->id,
        ]);
        $card2->tags()->attach($tagVerbs->id);

        $card3 = Card::factory()->create([
            'deck_id' => $this->deck->id,
            'user_id' => $this->user->id,
        ]);
        $card3->tags()->attach($tagN5->id);

        // Get next card with tag filter
        $response = getJson("/api/decks/{$this->deck->id}/review/next?tags=JLPT N5", [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(200);
        $card = $response->json('card');

        expect($card)->not->toBeNull();
        expect($card['tags'])->toContain('JLPT N5');
    });

    test('due count respects tag filter', function () {
        // Create or get tags
        $tagN5 = \App\Models\Tag::firstOrCreate(
            ['name' => 'JLPT N5', 'user_id' => $this->user->id],
            ['name' => 'JLPT N5', 'user_id' => $this->user->id]
        );
        $tagVerbs = \App\Models\Tag::firstOrCreate(
            ['name' => 'Verbs', 'user_id' => $this->user->id],
            ['name' => 'Verbs', 'user_id' => $this->user->id]
        );

        // Create cards with different tags
        $card1 = Card::factory()->create([
            'deck_id' => $this->deck->id,
            'user_id' => $this->user->id,
        ]);
        $card1->tags()->attach($tagN5->id);

        $card2 = Card::factory()->create([
            'deck_id' => $this->deck->id,
            'user_id' => $this->user->id,
        ]);
        $card2->tags()->attach($tagVerbs->id);

        $card3 = Card::factory()->create([
            'deck_id' => $this->deck->id,
            'user_id' => $this->user->id,
        ]);
        $card3->tags()->attach($tagN5->id);

        // Get due count with tag filter
        $response = getJson("/api/decks/{$this->deck->id}/due?tags=JLPT N5", [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'deck_id' => $this->deck->id,
                'due_count' => 0,
                'new_count' => 2, // Only 2 cards have JLPT N5 tag
                'total_available' => 2,
            ]);
    });
});

