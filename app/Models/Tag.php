<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tag extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'color',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get all of the cards that are assigned this tag.
     */
    public function cards(): MorphToMany
    {
        return $this->morphedByMany(Card::class, 'taggable');
    }

    /**
     * Get all of the decks that are assigned this tag.
     */
    public function decks(): MorphToMany
    {
        return $this->morphedByMany(Deck::class, 'taggable');
    }

    /**
     * Get all taggable models (cards, decks, etc.) for this tag
     */
    public function taggables()
    {
        return $this->hasMany(Taggable::class);
    }
}
