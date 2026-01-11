<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReviewLog extends Model
{
    protected $fillable = [
        'user_id',
        'card_id',
        'card_state_id',
        'rating',
        'review_duration_ms',
        'state_before',
        'state_after',
        'stability_before',
        'stability_after',
        'difficulty_before',
        'difficulty_after',
        'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
        'stability_before' => 'float',
        'stability_after' => 'float',
        'difficulty_before' => 'float',
        'difficulty_after' => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }

    public function cardState(): BelongsTo
    {
        return $this->belongsTo(CardState::class);
    }
}
