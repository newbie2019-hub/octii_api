<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CardMedia extends Model
{
    protected $fillable = [
        'card_id',
        'media_type',
        'file_path',
        'file_name',
        'file_size',
        'mime_type',
        'side',
        'position',
    ];

    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }
}
