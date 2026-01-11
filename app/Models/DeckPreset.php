<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DeckPreset extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'deck_id',
        'user_id',
        'name',
        'fsrs_parameters',
        'request_retention',
        'learning_steps',
        'graduating_interval',
        'easy_interval',
        'new_cards_per_day',
        'reviews_per_day',
    ];

    protected $casts = [
        'fsrs_parameters' => 'array',
        'learning_steps' => 'array',
        'request_retention' => 'float',
    ];

    public function deck(): BelongsTo
    {
        return $this->belongsTo(Deck::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
