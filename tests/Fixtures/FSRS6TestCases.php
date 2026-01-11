<?php

namespace Tests\Fixtures;

/**
 * FSRS-6 Test Cases for Validation
 *
 * These test cases are used to validate the PHP implementation
 * against the official TypeScript implementation
 */
class FSRS6TestCases
{
    public static function getTestCases(): array
    {
        return [
            'new_card_rating_again' => [
                'description' => 'New card rated as Again',
                'input' => [
                    'state' => 0, // New
                    'stability' => 0,
                    'difficulty' => 0,
                    'reps' => 0,
                    'lapses' => 0,
                    'rating' => 1, // Again
                ],
                'expected' => [
                    'state' => 1, // Learning
                    'stability_min' => 0.3,
                    'stability_max' => 0.5,
                    'difficulty_min' => 7.0,
                    'difficulty_max' => 7.5,
                ],
            ],
            'new_card_rating_hard' => [
                'description' => 'New card rated as Hard',
                'input' => [
                    'state' => 0, // New
                    'stability' => 0,
                    'difficulty' => 0,
                    'reps' => 0,
                    'lapses' => 0,
                    'rating' => 2, // Hard
                ],
                'expected' => [
                    'state' => 1, // Learning
                    'stability_min' => 0.5,
                    'stability_max' => 0.7,
                    'difficulty_min' => 6.0,
                    'difficulty_max' => 6.5,
                ],
            ],
            'new_card_rating_good' => [
                'description' => 'New card rated as Good',
                'input' => [
                    'state' => 0, // New
                    'stability' => 0,
                    'difficulty' => 0,
                    'reps' => 0,
                    'lapses' => 0,
                    'rating' => 3, // Good
                ],
                'expected' => [
                    'state' => 2, // Review
                    'stability_min' => 2.0,
                    'stability_max' => 3.0,
                    'difficulty_min' => 5.5,
                    'difficulty_max' => 6.0,
                ],
            ],
            'new_card_rating_easy' => [
                'description' => 'New card rated as Easy',
                'input' => [
                    'state' => 0, // New
                    'stability' => 0,
                    'difficulty' => 0,
                    'reps' => 0,
                    'lapses' => 0,
                    'rating' => 4, // Easy
                ],
                'expected' => [
                    'state' => 2, // Review
                    'stability_min' => 5.0,
                    'stability_max' => 6.5,
                    'difficulty_min' => 4.5,
                    'difficulty_max' => 6.0,
                ],
            ],
            'review_card_success_good' => [
                'description' => 'Review card rated as Good after 5 days',
                'input' => [
                    'state' => 2, // Review
                    'stability' => 10.0,
                    'difficulty' => 5.0,
                    'reps' => 5,
                    'lapses' => 0,
                    'elapsed_days' => 5,
                    'rating' => 3, // Good
                ],
                'expected' => [
                    'state' => 2, // Review
                    'stability_min' => 10.0, // Should increase
                    'difficulty_min' => 4.5,
                    'difficulty_max' => 5.5,
                ],
            ],
            'review_card_failure' => [
                'description' => 'Review card rated as Again',
                'input' => [
                    'state' => 2, // Review
                    'stability' => 10.0,
                    'difficulty' => 5.0,
                    'reps' => 5,
                    'lapses' => 0,
                    'elapsed_days' => 5,
                    'rating' => 1, // Again
                ],
                'expected' => [
                    'state' => 3, // Relearning
                    'stability_max' => 10.0, // Should decrease or stay same
                    'lapses' => 1,
                ],
            ],
            'high_stability_card' => [
                'description' => 'Card with high stability rated Good',
                'input' => [
                    'state' => 2, // Review
                    'stability' => 100.0,
                    'difficulty' => 3.0,
                    'reps' => 20,
                    'lapses' => 0,
                    'elapsed_days' => 50,
                    'rating' => 3, // Good
                ],
                'expected' => [
                    'state' => 2, // Review
                    'stability_min' => 100.0, // Should increase
                    'difficulty_min' => 2.5,
                    'difficulty_max' => 3.5,
                ],
            ],
            'high_difficulty_card' => [
                'description' => 'Card with high difficulty rated Good',
                'input' => [
                    'state' => 2, // Review
                    'stability' => 10.0,
                    'difficulty' => 9.0,
                    'reps' => 10,
                    'lapses' => 5,
                    'elapsed_days' => 5,
                    'rating' => 3, // Good
                ],
                'expected' => [
                    'state' => 2, // Review
                    'difficulty_min' => 8.5,
                    'difficulty_max' => 9.5,
                ],
            ],
        ];
    }

    /**
     * Get edge cases for testing
     */
    public static function getEdgeCases(): array
    {
        return [
            'zero_stability' => [
                'description' => 'Card with zero stability',
                'input' => [
                    'state' => 2,
                    'stability' => 0.0,
                    'difficulty' => 5.0,
                    'rating' => 3,
                ],
                'expected' => [
                    'interval_min' => 1, // Should return minimum interval
                ],
            ],
            'maximum_difficulty' => [
                'description' => 'Card reaching maximum difficulty',
                'input' => [
                    'state' => 2,
                    'stability' => 5.0,
                    'difficulty' => 9.9,
                    'rating' => 1, // Again
                ],
                'expected' => [
                    'difficulty_max' => 10.0, // Should be capped at 10
                ],
            ],
            'minimum_difficulty' => [
                'description' => 'Card reaching minimum difficulty',
                'input' => [
                    'state' => 2,
                    'stability' => 5.0,
                    'difficulty' => 1.1,
                    'rating' => 4, // Easy
                ],
                'expected' => [
                    'difficulty_min' => 1.0, // Should be capped at 1
                ],
            ],
        ];
    }
}

