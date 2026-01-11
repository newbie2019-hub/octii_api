<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudySession extends Model
{
    protected $fillable = [
        'user_id',
        'deck_id',
        'session_date',
        'cards_studied',
        'new_cards',
        'review_time_seconds',
        'correct_reviews',
        'incorrect_reviews',
        'accuracy_percentage',
    ];

    protected $casts = [
        'session_date' => 'date',
        'cards_studied' => 'integer',
        'new_cards' => 'integer',
        'review_time_seconds' => 'integer',
        'correct_reviews' => 'integer',
        'incorrect_reviews' => 'integer',
        'accuracy_percentage' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function deck(): BelongsTo
    {
        return $this->belongsTo(Deck::class);
    }

    /**
     * Calculate and update accuracy percentage
     */
    public function updateAccuracy(): void
    {
        $totalReviews = $this->correct_reviews + $this->incorrect_reviews;

        if ($totalReviews > 0) {
            $this->accuracy_percentage = round(($this->correct_reviews / $totalReviews) * 100, 2);
            $this->save();
        }
    }
}
