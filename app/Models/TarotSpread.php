<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TarotSpread extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'description',
        'card_count',
    ];

    public function positions(): HasMany
    {
        return $this->hasMany(TarotSpreadPosition::class)->orderBy('position_index');
    }
}
