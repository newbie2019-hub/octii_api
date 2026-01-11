<?php

namespace App\Models;

use App\Traits\Taggable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Deck extends Model
{
    use HasFactory, SoftDeletes, Taggable;

    protected $fillable = [
        'user_id',
        'parent_id',
        'name',
        'description',
        'cover_path',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Deck::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Deck::class, 'parent_id');
    }

    public function cards(): HasMany
    {
        return $this->hasMany(Card::class);
    }

    public function preset(): HasOne
    {
        return $this->hasOne(DeckPreset::class);
    }

    public function statistics(): HasOne
    {
        return $this->hasOne(DeckStatistics::class)->where('user_id', auth()->id());
    }

    public function studySessions(): HasMany
    {
        return $this->hasMany(StudySession::class);
    }

    /**
     * Get the latest study session for this deck (for the current user).
     */
    public function latestStudySession(): HasOne
    {
        return $this->hasOne(StudySession::class)
            ->where('user_id', auth()->id())
            ->latest('session_date');
    }
}
