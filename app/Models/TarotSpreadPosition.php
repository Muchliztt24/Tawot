<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TarotSpreadPosition extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'tarot_spread_id',
        'key',
        'label',
        'position_index',
    ];

    public function spread(): BelongsTo
    {
        return $this->belongsTo(TarotSpread::class, 'tarot_spread_id');
    }
}
