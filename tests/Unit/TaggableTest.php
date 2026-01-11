<?php

use App\Models\Card;
use App\Models\Deck;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Taggable Trait', function () {
    beforeEach(function () {
        $this->user = User::factory()->create();
        $this->deck = Deck::factory()->create(['user_id' => $this->user->id]);
    });

    test('card can have tags attached', function () {
        $card = Card::factory()->create([
            'deck_id' => $this->deck->id,
            'user_id' => $this->user->id,
        ]);

        $tag = Tag::create([
            'user_id' => $this->user->id,
            'name' => 'Important',
            'color' => '#FF0000',
        ]);

        $card->tags()->attach($tag->id);

        expect($card->tags)->toHaveCount(1);
        expect($card->tags->first()->name)->toBe('Important');
    });

    test('deck can have tags attached', function () {
        $tag = Tag::create([
            'user_id' => $this->user->id,
            'name' => 'Physics',
            'color' => '#00FF00',
        ]);

        $this->deck->tags()->attach($tag->id);

        expect($this->deck->tags)->toHaveCount(1);
        expect($this->deck->tags->first()->name)->toBe('Physics');
    });

    test('card can sync tags by ids', function () {
        $card = Card::factory()->create([
            'deck_id' => $this->deck->id,
            'user_id' => $this->user->id,
        ]);

        $tag1 = Tag::create(['user_id' => $this->user->id, 'name' => 'Tag1']);
        $tag2 = Tag::create(['user_id' => $this->user->id, 'name' => 'Tag2']);
        $tag3 = Tag::create(['user_id' => $this->user->id, 'name' => 'Tag3']);

        // Attach initial tags
        $card->syncTags([$tag1->id, $tag2->id]);
        expect($card->fresh()->tags)->toHaveCount(2);

        // Sync should replace
        $card->syncTags([$tag2->id, $tag3->id]);
        expect($card->fresh()->tags)->toHaveCount(2);
        expect($card->fresh()->tags->pluck('name')->toArray())->toEqual(['Tag2', 'Tag3']);
    });

    test('card can sync tags by names', function () {
        $card = Card::factory()->create([
            'deck_id' => $this->deck->id,
            'user_id' => $this->user->id,
        ]);

        $card->syncTagsByNames(['Math', 'Science'], $this->user->id);

        expect($card->fresh()->tags)->toHaveCount(2);
        expect($card->fresh()->tags->pluck('name')->toArray())->toContain('Math', 'Science');

        // Verify tags were created
        expect(Tag::where('user_id', $this->user->id)->count())->toBe(2);
    });

    test('card can check if it has a tag', function () {
        $card = Card::factory()->create([
            'deck_id' => $this->deck->id,
            'user_id' => $this->user->id,
        ]);

        $tag = Tag::create([
            'user_id' => $this->user->id,
            'name' => 'Important',
        ]);

        $card->tags()->attach($tag->id);

        expect($card->hasTag('Important'))->toBeTrue();
        expect($card->hasTag('NotImportant'))->toBeFalse();
        expect($card->hasTag($tag))->toBeTrue();
    });

    test('multiple cards can share the same tag', function () {
        $card1 = Card::factory()->create([
            'deck_id' => $this->deck->id,
            'user_id' => $this->user->id,
        ]);

        $card2 = Card::factory()->create([
            'deck_id' => $this->deck->id,
            'user_id' => $this->user->id,
        ]);

        $tag = Tag::create([
            'user_id' => $this->user->id,
            'name' => 'Shared',
        ]);

        $card1->tags()->attach($tag->id);
        $card2->tags()->attach($tag->id);

        expect($card1->fresh()->tags)->toHaveCount(1);
        expect($card2->fresh()->tags)->toHaveCount(1);
        expect($tag->cards)->toHaveCount(2);
    });

    test('card and deck can share the same tag', function () {
        $card = Card::factory()->create([
            'deck_id' => $this->deck->id,
            'user_id' => $this->user->id,
        ]);

        $tag = Tag::create([
            'user_id' => $this->user->id,
            'name' => 'Shared',
        ]);

        $card->tags()->attach($tag->id);
        $this->deck->tags()->attach($tag->id);

        expect($card->fresh()->tags)->toHaveCount(1);
        expect($this->deck->fresh()->tags)->toHaveCount(1);
        expect($tag->cards)->toHaveCount(1);
        expect($tag->decks)->toHaveCount(1);
    });

    test('deleting a card does not delete its tags', function () {
        $card = Card::factory()->create([
            'deck_id' => $this->deck->id,
            'user_id' => $this->user->id,
        ]);

        $tag = Tag::create([
            'user_id' => $this->user->id,
            'name' => 'Persistent',
        ]);

        $card->tags()->attach($tag->id);
        $card->delete();

        expect(Tag::find($tag->id))->not->toBeNull();
    });

    test('deleting a tag removes it from all tagged models', function () {
        $card = Card::factory()->create([
            'deck_id' => $this->deck->id,
            'user_id' => $this->user->id,
        ]);

        $tag = Tag::create([
            'user_id' => $this->user->id,
            'name' => 'ToDelete',
        ]);

        $card->tags()->attach($tag->id);
        $this->deck->tags()->attach($tag->id);

        expect($card->fresh()->tags)->toHaveCount(1);
        expect($this->deck->fresh()->tags)->toHaveCount(1);

        $tag->delete();

        expect($card->fresh()->tags)->toHaveCount(0);
        expect($this->deck->fresh()->tags)->toHaveCount(0);
    });
});

