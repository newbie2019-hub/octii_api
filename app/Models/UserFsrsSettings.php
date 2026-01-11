<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserFsrsSettings extends Model
{
    protected $fillable = [
        'user_id',
        'fsrs_parameters',
        'request_retention',
        'maximum_interval',
        'easy_bonus',
        'hard_factor',
        'new_cards_per_day',
        'reviews_per_day',
        'learning_steps',
        'graduating_interval',
        'easy_interval',
    ];

    protected $casts = [
        'fsrs_parameters' => 'array',
        'learning_steps' => 'array',
        'request_retention' => 'float',
        'easy_bonus' => 'float',
        'hard_factor' => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
