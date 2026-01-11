<?php

namespace App\Models;

use App\Traits\Taggable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Card extends Model
{
    use HasFactory, SoftDeletes, Taggable;

    protected $fillable = [
        'deck_id',
        'user_id',
        'front',
        'back',
        'hint',
        'metadata',
        'external_id',
        'card_type',
    ];

    protected $casts = [
        'metadata' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function deck(): BelongsTo
    {
        return $this->belongsTo(Deck::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(CardMedia::class);
    }

    public function cardState(): HasOne
    {
        return $this->hasOne(CardState::class)->where('user_id', auth()->id());
    }

    public function reviewLogs(): HasMany
    {
        return $this->hasMany(ReviewLog::class);
    }

    /**
     * Get cardState for a specific user (when not relying on auth)
     */
    public function cardStateForUser(User $user): HasOne
    {
        return $this->hasOne(CardState::class)->where('user_id', $user->id);
    }

    // Scopes
    public function scopeSuspended($query, User $user)
    {
        return $query->whereHas('cardState', function ($q) use ($user) {
            $q->where('user_id', $user->id)
              ->where('is_suspended', true);
        });
    }

    public function scopeNotSuspended($query, User $user)
    {
        return $query->where(function ($q) use ($user) {
            // Either no card state exists, or card state is not suspended
            $q->whereDoesntHave('cardState', function ($sq) use ($user) {
                $sq->where('user_id', $user->id);
            })
            ->orWhereHas('cardState', function ($sq) use ($user) {
                $sq->where('user_id', $user->id)
                   ->where('is_suspended', false);
            });
        });
    }

    public function scopeLeeches($query, User $user)
    {
        return $query->whereHas('cardState', function ($q) use ($user) {
            $q->where('user_id', $user->id)
              ->where('is_leech', true);
        });
    }

    public function scopeDueForReview($query, User $user)
    {
        return $query->whereHas('cardState', function ($q) use ($user) {
            $q->where('user_id', $user->id)
              ->where('due', '<=', now())
              ->where('is_suspended', false);
        });
    }
}
