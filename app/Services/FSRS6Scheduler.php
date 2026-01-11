<?php

namespace App\Services;

use App\Models\CardState;

class FSRS6Scheduler
{
    // FSRS-6 default parameters (22 weights)
    // Based on FSRS-6 specification from open-spaced-repetition/ts-fsrs
    private const DEFAULT_PARAMETERS = [
        'w' => [
            0.4, 0.6, 2.4, 5.8, 4.93, 0.94, 0.86, 0.01, 1.49,
            0.14, 0.94, 2.18, 0.05, 0.34, 1.26, 0.29, 2.61,
            0.72, 0.0, 1.0, 1.0, 0.0
        ],
        'request_retention' => 0.9,
        'maximum_interval' => 36500,
        'easy_bonus' => 1.3,
        'hard_factor' => 1.2,
    ];

    private const DECAY = -0.5;
    private const FACTOR = 0.9 ** (1 / self::DECAY) - 1;

    /**
     * Initialize a new card state
     */
    public function initializeCard(array $params = []): array
    {
        $params = array_merge(self::DEFAULT_PARAMETERS, $params);

        return [
            'stability' => 0,
            'difficulty' => 0,
            'elapsed_days' => 0,
            'scheduled_days' => 0,
            'reps' => 0,
            'lapses' => 0,
            'state' => 0, // New
            'last_review' => null,
            'due' => now(),
            'retrievability' => 0,
        ];
    }

    /**
     * Calculate next card state after review
     *
     * @param CardState $currentState
     * @param int $rating 1=Again, 2=Hard, 3=Good, 4=Easy
     * @param array $params FSRS parameters
     * @return array Next state data
     */
    public function nextState(CardState $currentState, int $rating, array $params = []): array
    {
        $params = array_merge(self::DEFAULT_PARAMETERS, $params);
        $w = $params['w'];

        $currentDate = now();
        $elapsedDays = $currentState->last_review
            ? $currentDate->diffInDays($currentState->last_review)
            : 0;

        // Calculate retrievability if card is not new
        $retrievability = 0;
        if ($currentState->state > 0 && $currentState->stability > 0) {
            $retrievability = $this->calculateRetrievability($currentState, $elapsedDays);
        }

        $state = $currentState->state;
        $stability = $currentState->stability;
        $difficulty = $currentState->difficulty;
        $reps = $currentState->reps;
        $lapses = $currentState->lapses;

        // Handle new card
        if ($state == 0) {
            $stability = $this->initStability($rating, $w);
            $difficulty = $this->initDifficulty($rating, $w);
            $reps = 1;

            // State transitions for new cards
            if ($rating == 1) {
                $state = 1; // Learning
            } else if ($rating == 2) {
                $state = 1; // Learning
            } else if ($rating == 3) {
                $state = 2; // Review
            } else {
                $state = 2; // Review
            }
        } else {
            // Update difficulty
            $difficulty = $this->nextDifficulty($difficulty, $rating, $w);

            // Update stability based on rating
            if ($rating == 1) {
                // Failed review
                $stability = $this->nextForgetStability($difficulty, $stability, $retrievability, $w);
                $lapses++;
                $state = 3; // Relearning
            } else {
                // Successful review
                $stability = $this->nextRecallStability($difficulty, $stability, $retrievability, $rating, $w);
                $reps++;
                $state = 2; // Review
            }
        }

        // Calculate next interval
        $interval = $this->nextInterval($stability, $params['request_retention']);
        $interval = min($interval, $params['maximum_interval']);
        $interval = max($interval, 1);

        $scheduledDays = $interval;
        $dueDate = $currentDate->copy()->addDays($interval);

        return [
            'stability' => round($stability, 4),
            'difficulty' => round($difficulty, 4),
            'elapsed_days' => $elapsedDays,
            'scheduled_days' => $scheduledDays,
            'reps' => $reps,
            'lapses' => $lapses,
            'state' => $state,
            'last_review' => $currentDate,
            'due' => $dueDate,
            'retrievability' => round($retrievability, 6),
        ];
    }

    /**
     * Get intervals for all 4 rating options
     */
    public function getNextIntervals(CardState $state, array $params = []): array
    {
        $intervals = [];

        foreach ([1, 2, 3, 4] as $rating) {
            $nextState = $this->nextState($state, $rating, $params);
            $intervals[$this->getRatingLabel($rating)] = $nextState['scheduled_days'];
        }

        return $intervals;
    }

    /**
     * Calculate current retrievability
     */
    public function calculateRetrievability(CardState $state, int $elapsedDays): float
    {
        if ($state->stability <= 0) {
            return 0;
        }

        $retrievability = pow(1 + self::FACTOR * $elapsedDays / $state->stability, self::DECAY);
        return max(0, min(1, $retrievability));
    }

    /**
     * Initialize stability for a new card
     */
    private function initStability(int $rating, array $w): float
    {
        // S_0(R) = w[R-1]
        return max(0.1, $w[$rating - 1]);
    }

    /**
     * Initialize difficulty for a new card
     */
    private function initDifficulty(int $rating, array $w): float
    {
        // D_0(R) = w[4] - w[5] * (R - 3)
        $difficulty = $w[4] - $w[5] * ($rating - 3);
        return $this->constrainDifficulty($difficulty);
    }

    /**
     * Calculate next difficulty
     */
    private function nextDifficulty(float $difficulty, int $rating, array $w): float
    {
        // D_t+1(D_t, R) = w[7] * D_0(4) + (1 - w[7]) * D_t - w[6] * (R - 3)
        $d0_4 = $w[4] - $w[5] * (4 - 3); // D_0(4)
        $nextD = $w[7] * $d0_4 + (1 - $w[7]) * $difficulty - $w[6] * ($rating - 3);

        return $this->constrainDifficulty($nextD);
    }

    /**
     * Calculate next stability after forgetting (rating = 1)
     */
    private function nextForgetStability(float $difficulty, float $stability, float $retrievability, array $w): float
    {
        // S'_f(D, S, R) = w[11] * D^(-w[12]) * ((S+1)^w[13] - 1) * e^(w[14] * (1-R))
        $nextS = $w[11]
            * pow($difficulty, -$w[12])
            * (pow($stability + 1, $w[13]) - 1)
            * exp($w[14] * (1 - $retrievability));

        return max(0.1, $nextS);
    }

    /**
     * Calculate next stability after successful recall
     */
    private function nextRecallStability(float $difficulty, float $stability, float $retrievability, int $rating, array $w): float
    {
        // Hard factor adjustment
        $hardPenalty = ($rating == 2) ? $w[15] : 1;

        // Easy bonus adjustment
        $easyBonus = ($rating == 4) ? $w[16] : 1;

        // S'_r(D, S, R) = S * (e^(w[8]) * (11 - D) * S^(-w[9]) * (e^(w[10] * (1 - R))) - 1) * hardPenalty * easyBonus
        $nextS = $stability * (
            exp($w[8]) *
            (11 - $difficulty) *
            pow($stability, -$w[9]) *
            (exp($w[10] * (1 - $retrievability)) - 1)
        ) * $hardPenalty * $easyBonus;

        $nextS = $stability + $nextS;

        return max(0.1, $nextS);
    }

    /**
     * Calculate next interval in days
     */
    private function nextInterval(float $stability, float $requestRetention): int
    {
        if ($stability <= 0) {
            return 1;
        }

        // I = S * (R^(1/DECAY) - 1) / FACTOR
        $interval = $stability * (pow($requestRetention, 1 / self::DECAY) - 1) / self::FACTOR;

        return max(1, (int) round($interval));
    }

    /**
     * Constrain difficulty to valid range [1, 10]
     */
    private function constrainDifficulty(float $difficulty): float
    {
        return max(1, min(10, $difficulty));
    }

    /**
     * Get rating label
     */
    private function getRatingLabel(int $rating): string
    {
        return match ($rating) {
            1 => 'again',
            2 => 'hard',
            3 => 'good',
            4 => 'easy',
            default => 'unknown',
        };
    }

    /**
     * Get default parameters
     */
    public static function getDefaultParameters(): array
    {
        return self::DEFAULT_PARAMETERS;
    }
}

