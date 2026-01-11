<?php

namespace App\Services;

use App\Models\Card;
use App\Models\CardState;
use App\Models\Deck;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

class LeechDetector
{
    /**
     * Check if card qualifies as a leech
     */
    public function checkForLeech(Card $card, User $user): bool
    {
        $state = $card->cardState;

        if (!$state) {
            return false;
        }

        $threshold = $state->leech_threshold ?? 8;

        // A card is a leech if it has >= threshold lapses and is in Review state
        if ($state->lapses >= $threshold && $state->state === 2) {
            $state->update(['is_leech' => true]);

            Log::info('Card marked as leech', [
                'card_id' => $card->id,
                'user_id' => $user->id,
                'lapses' => $state->lapses,
                'threshold' => $threshold,
            ]);

            return true;
        }

        return false;
    }

    /**
     * Mark card as leech manually
     */
    public function markAsLeech(Card $card, User $user): void
    {
        $state = $card->cardState ?? CardState::where('card_id', $card->id)
            ->where('user_id', $user->id)
            ->first();

        if ($state) {
            $state->update(['is_leech' => true]);
        }

        Log::info('Card manually marked as leech', [
            'card_id' => $card->id,
        ]);
    }

    /**
     * Remove leech flag from card
     */
    public function unleech(Card $card, User $user): void
    {
        $state = $card->cardState ?? CardState::where('card_id', $card->id)
            ->where('user_id', $user->id)
            ->first();

        if ($state) {
            $state->update(['is_leech' => false]);
        }

        Log::info('Leech flag removed from card', [
            'card_id' => $card->id,
        ]);
    }

    /**
     * Get all leech cards for user
     */
    public function getLeechCards(User $user, ?int $deckId = null): Collection
    {
        $query = Card::where('user_id', $user->id)
            ->whereHas('cardState', function ($q) use ($user) {
                $q->where('user_id', $user->id)
                  ->where('is_leech', true);
            })
            ->with(['deck', 'cardState', 'tags']);

        if ($deckId) {
            $query->where('deck_id', $deckId);
        }

        return $query->get();
    }

    /**
     * Auto-suspend leeches for a user
     */
    public function autoSuspendLeeches(User $user): int
    {
        $leeches = $this->getLeechCards($user);
        $count = 0;

        foreach ($leeches as $leech) {
            $state = $leech->cardState;
            if ($state && !$state->is_suspended) {
                $state->update([
                    'is_suspended' => true,
                    'suspended_at' => now(),
                ]);
                $count++;
            }
        }

        Log::info('Auto-suspended leeches', [
            'user_id' => $user->id,
            'count' => $count,
        ]);

        return $count;
    }

    /**
     * Get leech statistics for user
     */
    public function getLeechStats(User $user): array
    {
        $total = CardState::where('user_id', $user->id)
            ->where('is_leech', true)
            ->count();

        $suspended = CardState::where('user_id', $user->id)
            ->where('is_leech', true)
            ->where('is_suspended', true)
            ->count();

        $byDeck = CardState::where('user_id', $user->id)
            ->where('is_leech', true)
            ->join('cards', 'card_states.card_id', '=', 'cards.id')
            ->select('cards.deck_id', \DB::raw('count(*) as count'))
            ->groupBy('cards.deck_id')
            ->get()
            ->mapWithKeys(function ($item) {
                $deck = Deck::find($item->deck_id);
                return [$deck?->name ?? 'Unknown' => $item->count];
            })
            ->toArray();

        return [
            'total_leeches' => $total,
            'suspended_leeches' => $suspended,
            'active_leeches' => $total - $suspended,
            'by_deck' => $byDeck,
        ];
    }
}

