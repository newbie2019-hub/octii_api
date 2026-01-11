<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CardState extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'card_id',
        'user_id',
        'stability',
        'difficulty',
        'elapsed_days',
        'scheduled_days',
        'reps',
        'lapses',
        'state',
        'last_review',
        'due',
        'retrievability',
        'is_suspended',
        'is_leech',
        'leech_threshold',
        'suspended_at',
    ];

    protected $casts = [
        'last_review' => 'datetime',
        'due' => 'datetime',
        'stability' => 'float',
        'difficulty' => 'float',
        'retrievability' => 'float',
        'is_suspended' => 'boolean',
        'is_leech' => 'boolean',
        'suspended_at' => 'datetime',
    ];

    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
