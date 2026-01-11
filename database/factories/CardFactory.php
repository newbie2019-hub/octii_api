<?php

namespace Database\Factories;

use App\Models\Card;
use App\Models\Deck;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Card>
 */
class CardFactory extends Factory
{
    protected $model = Card::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'deck_id' => Deck::factory(),
            'user_id' => User::factory(),
            'front' => fake()->sentence() . '?',
            'back' => fake()->paragraph(),
            'external_id' => fake()->optional()->uuid(),
            'card_type' => fake()->optional()->randomElement(['basic', 'cloze', 'reverse']),
        ];
    }

    /**
     * Indicate that the card is suspended (note: this would need a card_state).
     */
    public function suspended(): static
    {
        return $this->state(fn (array $attributes) => [
            // Suspension is tracked in card_states, not cards
        ]);
    }

    /**
     * Indicate that the card is a leech (note: this would need a card_state).
     */
    public function leech(): static
    {
        return $this->state(fn (array $attributes) => [
            // Leech status is tracked in card_states, not cards
        ]);
    }
}

