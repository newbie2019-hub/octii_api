<?php

namespace App\Http\Resources;

use App\Models\CardState;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class DeckResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'parent_id' => $this->parent_id,
            'name' => $this->name,
            'description' => $this->description,
            'cover_url' => $this->cover_path ? Storage::disk('public')->url($this->cover_path) : null,
            'cards_count' => $this->getTotalCardsCount(),
            'cards' => CardResource::collection($this->whenLoaded('cards')),
            'parent' => new DeckResource($this->whenLoaded('parent')),
            'children' => DeckResource::collection($this->whenLoaded('children')),
            'children_count' => $this->whenCounted('children'),
            'tags' => $this->whenLoaded('tags', function () {
                return $this->tags->map(function ($tag) {
                    return [
                        'id' => $tag->id,
                        'name' => $tag->name,
                        'color' => $tag->color,
                    ];
                });
            }),

            // Key metrics (flattened for easy access)
            'mastery_percentage' => $this->when(
                $this->relationLoaded('statistics'),
                fn () => (float) ($this->statistics?->mastery_percentage ?? 0),
                0
            ),
            'new_count' => $this->getTotalNewCount(),
            'due_count' => $this->getTotalDueCount(),
            'accuracy' => $this->when(
                $this->relationLoaded('latestStudySession'),
                fn () => $this->latestStudySession?->accuracy_percentage !== null
                    ? (float) $this->latestStudySession->accuracy_percentage
                    : null,
                null
            ),

            // Latest study session info
            'last_studied_at' => $this->whenLoaded('latestStudySession', function () {
                return $this->latestStudySession?->session_date?->toIso8601String();
            }),
            'has_been_studied' => $this->whenLoaded('latestStudySession', function () {
                return $this->latestStudySession !== null;
            }),

            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Get the total cards count including all subdecks.
     */
    protected function getTotalCardsCount(): int
    {
        $ownCount = $this->cards_count ?? 0;

        if ($this->relationLoaded('children') && $this->children->isNotEmpty()) {
            foreach ($this->children as $child) {
                $ownCount += $this->getChildCardsCount($child);
            }
        }

        return $ownCount;
    }

    /**
     * Recursively get cards count from a child deck.
     */
    protected function getChildCardsCount($deck): int
    {
        $count = $deck->cards_count ?? 0;

        if ($deck->relationLoaded('children') && $deck->children->isNotEmpty()) {
            foreach ($deck->children as $child) {
                $count += $this->getChildCardsCount($child);
            }
        }

        return $count;
    }

    /**
     * Get the total new cards count including all subdecks.
     */
    protected function getTotalNewCount(): int
    {
        $ownNewCount = $this->getOwnNewCount();

        if ($this->relationLoaded('children') && $this->children->isNotEmpty()) {
            foreach ($this->children as $child) {
                $ownNewCount += $this->getChildNewCount($child);
            }
        }

        return $ownNewCount;
    }

    /**
     * Get this deck's own new count.
     */
    protected function getOwnNewCount(): int
    {
        if ($this->relationLoaded('statistics') && $this->statistics !== null) {
            return $this->statistics->new_count ?? 0;
        }

        // All cards are new if no statistics exist
        return $this->cards_count ?? 0;
    }

    /**
     * Recursively get new count from a child deck.
     */
    protected function getChildNewCount($deck): int
    {
        if ($deck->relationLoaded('statistics') && $deck->statistics !== null) {
            $count = $deck->statistics->new_count ?? 0;
        } else {
            // All cards are new if no statistics exist
            $count = $deck->cards_count ?? 0;
        }

        if ($deck->relationLoaded('children') && $deck->children->isNotEmpty()) {
            foreach ($deck->children as $child) {
                $count += $this->getChildNewCount($child);
            }
        }

        return $count;
    }

    /**
     * Get the total due cards count including all subdecks.
     * Due cards are cards with state != 'new' and due date <= now.
     */
    protected function getTotalDueCount(): int
    {
        $ownDueCount = $this->getOwnDueCount();

        if ($this->relationLoaded('children') && $this->children->isNotEmpty()) {
            foreach ($this->children as $child) {
                $ownDueCount += $this->getChildDueCount($child);
            }
        }

        return $ownDueCount;
    }

    /**
     * Get this deck's own due count (excluding new cards).
     * State values: 0=New, 1=Learning, 2=Review, 3=Relearning
     */
    protected function getOwnDueCount(): int
    {
        $userId = auth()->id();

        if (!$userId) {
            return 0;
        }

        return CardState::whereHas('card', function ($query) {
                $query->where('deck_id', $this->id);
            })
            ->where('user_id', $userId)
            ->where('is_suspended', false)
            ->where('state', '!=', 0) // Exclude new cards (state 0)
            ->where('due', '<=', now())
            ->count();
    }

    /**
     * Recursively get due count from a child deck.
     * State values: 0=New, 1=Learning, 2=Review, 3=Relearning
     */
    protected function getChildDueCount($deck): int
    {
        $userId = auth()->id();

        if (!$userId) {
            return 0;
        }

        $count = CardState::whereHas('card', function ($query) use ($deck) {
                $query->where('deck_id', $deck->id);
            })
            ->where('user_id', $userId)
            ->where('is_suspended', false)
            ->where('state', '!=', 0) // Exclude new cards (state 0)
            ->where('due', '<=', now())
            ->count();

        if ($deck->relationLoaded('children') && $deck->children->isNotEmpty()) {
            foreach ($deck->children as $child) {
                $count += $this->getChildDueCount($child);
            }
        }

        return $count;
    }
}
