<?php

namespace App\Services;

use App\Models\CardState;
use App\Models\Deck;
use App\Models\User;

class MasteryCalculator
{
    /**
     * Calculate individual card mastery (0-100)
     */
    public function calculateCardMastery(CardState $state): float
    {
        // Stability score (0-100) - normalized by 100 days
        $stabilityScore = min($state->stability / 100, 1.0) * 100;

        // State score based on learning state
        $stateScores = [
            0 => 0,   // New
            1 => 25,  // Learning
            2 => 75,  // Review
            3 => 50,  // Relearning
        ];
        $stateScore = $stateScores[$state->state] ?? 0;

        // Retrievability score (0-100)
        $retrievabilityScore = ($state->retrievability ?? 0) * 100;

        // Weighted average
        $mastery = ($stabilityScore * 0.5) + ($stateScore * 0.3) + ($retrievabilityScore * 0.2);

        return round($mastery, 2);
    }

    /**
     * Calculate deck-level mastery
     */
    public function calculateDeckMastery(Deck $deck, User $user): array
    {
        $cards = $deck->cards()->where('user_id', $user->id)->get();

        if ($cards->isEmpty()) {
            return [
                'mastery_percentage' => 0,
                'total_cards' => 0,
                'new_count' => 0,
                'learning_count' => 0,
                'review_count' => 0,
                'relearning_count' => 0,
                'mastered_count' => 0,
                'suspended_count' => 0,
                'leech_count' => 0,
                'average_retention' => 0,
            ];
        }

        $totalMastery = 0;
        $totalRetention = 0;
        $counts = [
            'total' => $cards->count(),
            'new' => 0,
            'learning' => 0,
            'review' => 0,
            'relearning' => 0,
            'mastered' => 0,
            'suspended' => 0,
            'leech' => 0,
        ];

        foreach ($cards as $card) {
            // Get card state
            $state = CardState::where('card_id', $card->id)
                ->where('user_id', $user->id)
                ->first();

            // Count suspended and leeches (from card_state)
            if ($state && $state->is_suspended) {
                $counts['suspended']++;
            }
            if ($state && $state->is_leech) {
                $counts['leech']++;
            }

            if ($state) {
                // Count by state
                match ($state->state) {
                    0 => $counts['new']++,
                    1 => $counts['learning']++,
                    2 => $counts['review']++,
                    3 => $counts['relearning']++,
                    default => null,
                };

                // Check if mastered (stability > 100 days)
                if ($state->stability > 100) {
                    $counts['mastered']++;
                }

                // Calculate mastery
                $cardMastery = $this->calculateCardMastery($state);
                $totalMastery += $cardMastery;

                // Add retrievability
                $totalRetention += $state->retrievability ?? 0;
            } else {
                // New card with no state
                $counts['new']++;
            }
        }

        $masteryPercentage = $counts['total'] > 0 ? $totalMastery / $counts['total'] : 0;
        $averageRetention = $counts['total'] > 0 ? $totalRetention / $counts['total'] : 0;

        return [
            'mastery_percentage' => round($masteryPercentage, 2),
            'total_cards' => $counts['total'],
            'new_count' => $counts['new'],
            'learning_count' => $counts['learning'],
            'review_count' => $counts['review'],
            'relearning_count' => $counts['relearning'],
            'mastered_count' => $counts['mastered'],
            'suspended_count' => $counts['suspended'],
            'leech_count' => $counts['leech'],
            'average_retention' => round($averageRetention, 4),
        ];
    }

    /**
     * Calculate user overall mastery
     */
    public function calculateUserMastery(User $user): array
    {
        $decks = $user->decks;

        if ($decks->isEmpty()) {
            return [
                'overall_mastery' => 0,
                'total_decks' => 0,
                'total_cards' => 0,
                'decks_breakdown' => [],
            ];
        }

        $totalMastery = 0;
        $totalCards = 0;
        $decksBreakdown = [];

        foreach ($decks as $deck) {
            $deckMastery = $this->calculateDeckMastery($deck, $user);

            if ($deckMastery['total_cards'] > 0) {
                $totalMastery += $deckMastery['mastery_percentage'] * $deckMastery['total_cards'];
                $totalCards += $deckMastery['total_cards'];

                $decksBreakdown[] = [
                    'deck_id' => $deck->id,
                    'deck_name' => $deck->name,
                    'mastery' => $deckMastery['mastery_percentage'],
                    'cards' => $deckMastery['total_cards'],
                ];
            }
        }

        $overallMastery = $totalCards > 0 ? $totalMastery / $totalCards : 0;

        return [
            'overall_mastery' => round($overallMastery, 2),
            'total_decks' => $decks->count(),
            'total_cards' => $totalCards,
            'decks_breakdown' => $decksBreakdown,
        ];
    }

    /**
     * Get detailed mastery breakdown
     */
    public function getMasteryBreakdown(Deck $deck, User $user): array
    {
        $mastery = $this->calculateDeckMastery($deck, $user);

        // Add percentage breakdowns
        $total = $mastery['total_cards'];

        if ($total > 0) {
            $mastery['percentages'] = [
                'new' => round(($mastery['new_count'] / $total) * 100, 1),
                'learning' => round(($mastery['learning_count'] / $total) * 100, 1),
                'review' => round(($mastery['review_count'] / $total) * 100, 1),
                'relearning' => round(($mastery['relearning_count'] / $total) * 100, 1),
                'mastered' => round(($mastery['mastered_count'] / $total) * 100, 1),
            ];
        } else {
            $mastery['percentages'] = [
                'new' => 0,
                'learning' => 0,
                'review' => 0,
                'relearning' => 0,
                'mastered' => 0,
            ];
        }

        // Add due cards count
        $dueCards = CardState::whereHas('card', function ($q) use ($deck, $user) {
                $q->where('deck_id', $deck->id)
                  ->where('user_id', $user->id);
            })
            ->where('user_id', $user->id)
            ->where('is_suspended', false)
            ->where('due', '<=', now())
            ->count();

        $mastery['due_cards'] = $dueCards;

        // Add overdue cards count
        $overdueCards = CardState::whereHas('card', function ($q) use ($deck, $user) {
                $q->where('deck_id', $deck->id)
                  ->where('user_id', $user->id);
            })
            ->where('user_id', $user->id)
            ->where('is_suspended', false)
            ->where('due', '<', now()->subDay())
            ->count();

        $mastery['overdue_cards'] = $overdueCards;

        return $mastery;
    }
}

