<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TarotCard extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'arcana',
        'number',
        'image_path',
        'meaning_upright',
        'meaning_reversed',
        'keywords_upright',
        'keywords_reversed',
    ];

    protected function casts(): array
    {
        return [
            'keywords_upright' => 'array',
            'keywords_reversed' => 'array',
        ];
    }
}
