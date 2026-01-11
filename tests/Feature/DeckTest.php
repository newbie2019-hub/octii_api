<?php

use App\Models\Deck;
use App\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;
use function Pest\Laravel\deleteJson;

describe('Deck Management', function () {
    beforeEach(function () {
        $this->user = User::factory()->create();
        $this->token = $this->user->createToken('test-token')->plainTextToken;
    });

    test('user can list their decks', function () {
        // Create some decks for the user
        Deck::factory()->count(3)->create(['user_id' => $this->user->id]);

        // Create decks for another user (should not appear)
        $otherUser = User::factory()->create();
        Deck::factory()->count(2)->create(['user_id' => $otherUser->id]);

        $response = getJson('/api/decks', [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => ['id', 'name', 'description', 'created_at', 'updated_at']
                ],
                'meta' => ['current_page', 'last_page', 'per_page', 'total']
            ])
            ->assertJson([
                'success' => true,
                'meta' => ['total' => 3]
            ]);
    });

    test('user can create a deck with valid data', function () {
        $response = postJson('/api/decks', [
            'name' => 'My Test Deck',
            'description' => 'A deck for testing purposes',
        ], [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['id', 'name', 'description', 'user_id', 'created_at', 'updated_at']
            ])
            ->assertJson([
                'success' => true,
                'message' => 'Deck created successfully',
                'data' => [
                    'name' => 'My Test Deck',
                    'description' => 'A deck for testing purposes',
                ]
            ]);

        assertDatabaseHas('decks', [
            'name' => 'My Test Deck',
            'user_id' => $this->user->id,
        ]);
    });

    test('user can create a deck without description', function () {
        $response = postJson('/api/decks', [
            'name' => 'Minimal Deck',
        ], [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Minimal Deck',
                    'description' => null,
                ]
            ]);
    });

    test('deck creation validates required fields', function () {
        $response = postJson('/api/decks', [], [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    });

    test('deck creation validates name length', function () {
        $response = postJson('/api/decks', [
            'name' => str_repeat('a', 256), // Exceeds 255 character limit
        ], [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name']);
    });

    test('user can view their own deck', function () {
        $deck = Deck::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Test Deck',
        ]);

        $response = getJson("/api/decks/{$deck->id}", [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $deck->id,
                    'name' => 'Test Deck',
                ]
            ]);
    });

    test('user cannot view another users deck', function () {
        $otherUser = User::factory()->create();
        $deck = Deck::factory()->create(['user_id' => $otherUser->id]);

        $response = getJson("/api/decks/{$deck->id}", [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'Deck not found',
            ]);
    });

    test('user can update their own deck', function () {
        $deck = Deck::factory()->create([
            'user_id' => $this->user->id,
            'name' => 'Original Name',
        ]);

        $response = putJson("/api/decks/{$deck->id}", [
            'name' => 'Updated Name',
            'description' => 'Updated description',
        ], [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Deck updated successfully',
                'data' => [
                    'id' => $deck->id,
                    'name' => 'Updated Name',
                    'description' => 'Updated description',
                ]
            ]);

        assertDatabaseHas('decks', [
            'id' => $deck->id,
            'name' => 'Updated Name',
        ]);
    });

    test('user cannot update another users deck', function () {
        $otherUser = User::factory()->create();
        $deck = Deck::factory()->create(['user_id' => $otherUser->id]);

        $response = putJson("/api/decks/{$deck->id}", [
            'name' => 'Hacked Name',
        ], [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(404);
    });

    test('user can delete their own deck', function () {
        $deck = Deck::factory()->create(['user_id' => $this->user->id]);

        $response = deleteJson("/api/decks/{$deck->id}", [], [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Deck deleted successfully',
            ]);

        // Check soft delete
        expect(Deck::withTrashed()->find($deck->id))->not->toBeNull();
        expect(Deck::find($deck->id))->toBeNull();
    });

    test('user cannot delete another users deck', function () {
        $otherUser = User::factory()->create();
        $deck = Deck::factory()->create(['user_id' => $otherUser->id]);

        $response = deleteJson("/api/decks/{$deck->id}", [], [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(404);

        // Deck should still exist
        expect(Deck::find($deck->id))->not->toBeNull();
    });

    test('user can create a deck with a parent deck', function () {
        $parentDeck = Deck::factory()->create(['user_id' => $this->user->id]);

        $response = postJson('/api/decks', [
            'name' => 'Child Deck',
            'parent_id' => $parentDeck->id,
        ], [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Child Deck',
                    'parent_id' => $parentDeck->id,
                ]
            ]);
    });

    test('user cannot set parent deck from another user', function () {
        $otherUser = User::factory()->create();
        $otherUserDeck = Deck::factory()->create(['user_id' => $otherUser->id]);

        $response = postJson('/api/decks', [
            'name' => 'My Deck',
            'parent_id' => $otherUserDeck->id,
        ], [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['parent_id']);
    });

    test('unauthenticated user cannot access deck endpoints', function () {
        $deck = Deck::factory()->create(['user_id' => $this->user->id]);

        getJson('/api/decks')->assertStatus(401);
        postJson('/api/decks', ['name' => 'Test'])->assertStatus(401);
        getJson("/api/decks/{$deck->id}")->assertStatus(401);
        putJson("/api/decks/{$deck->id}", ['name' => 'Test'])->assertStatus(401);
        deleteJson("/api/decks/{$deck->id}")->assertStatus(401);
    });

    test('pagination works correctly', function () {
        // Create 20 decks
        Deck::factory()->count(20)->create(['user_id' => $this->user->id]);

        $response = getJson('/api/decks?per_page=5', [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'meta' => [
                    'per_page' => 5,
                    'current_page' => 1,
                    'last_page' => 4,
                    'total' => 20,
                ]
            ]);

        expect(count($response->json('data')))->toBe(5);
    });

    test('user can create deck with cards', function () {
        $response = postJson('/api/decks', [
            'name' => 'Deck with Cards',
            'description' => 'Testing card creation',
            'cards' => [
                [
                    'front' => 'What is PHP?',
                    'back' => 'A server-side scripting language',
                ],
                [
                    'front' => 'What is Laravel?',
                    'back' => 'A PHP web framework',
                    'card_type' => 'basic',
                ]
            ]
        ], [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Deck created successfully',
            ]);

        $deckId = $response->json('data.id');

        assertDatabaseHas('cards', [
            'deck_id' => $deckId,
            'front' => 'What is PHP?',
        ]);

        assertDatabaseHas('cards', [
            'deck_id' => $deckId,
            'front' => 'What is Laravel?',
        ]);
    });

    test('deck creation validates card fields when cards are provided', function () {
        $response = postJson('/api/decks', [
            'name' => 'Deck with Invalid Cards',
            'cards' => [
                [
                    'front' => 'Question with no back',
                    // Missing 'back' field
                ]
            ]
        ], [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['cards.0.back']);
    });
});

