<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HourlyStudyMetric extends Model
{
    protected $fillable = [
        'user_id',
        'study_date',
        'study_hour',
        'cards_studied',
        'correct_reviews',
        'incorrect_reviews',
        'total_review_time_ms',
        'avg_time_per_card_ms',
        'accuracy_percentage',
    ];

    protected $casts = [
        'study_date' => 'date',
        'study_hour' => 'integer',
        'cards_studied' => 'integer',
        'correct_reviews' => 'integer',
        'incorrect_reviews' => 'integer',
        'total_review_time_ms' => 'integer',
        'avg_time_per_card_ms' => 'decimal:2',
        'accuracy_percentage' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Calculate and update derived metrics
     */
    public function recalculate(): void
    {
        if ($this->cards_studied > 0) {
            $this->avg_time_per_card_ms = round($this->total_review_time_ms / $this->cards_studied, 2);
        }

        $totalReviews = $this->correct_reviews + $this->incorrect_reviews;
        if ($totalReviews > 0) {
            $this->accuracy_percentage = round(($this->correct_reviews / $totalReviews) * 100, 2);
        }
    }
}
