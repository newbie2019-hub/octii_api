<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeckStatistics extends Model
{
    protected $fillable = [
        'user_id',
        'deck_id',
        'total_cards',
        'new_count',
        'learning_count',
        'review_count',
        'relearning_count',
        'mastered_count',
        'suspended_count',
        'leech_count',
        'mastery_percentage',
        'average_retention',
        'daily_review_count',
        'daily_new_count',
        'last_calculated_at',
    ];

    protected $casts = [
        'mastery_percentage' => 'decimal:2',
        'average_retention' => 'decimal:4',
        'last_calculated_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function deck(): BelongsTo
    {
        return $this->belongsTo(Deck::class);
    }
}
