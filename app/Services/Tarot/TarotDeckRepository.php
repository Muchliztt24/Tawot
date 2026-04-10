<?php

namespace App\Services\Tarot;

use App\Models\TarotCard;
use App\Models\TarotSpread;

class TarotDeckRepository
{
    public function allCards(): array
    {
        return TarotCard::query()
            ->orderBy('arcana')
            ->orderBy('number')
            ->orderBy('name')
            ->get()
            ->map(fn (TarotCard $card): array => $this->mapCard($card))
            ->all();
    }

    public function card(string $slug): ?array
    {
        $card = TarotCard::query()->where('slug', $slug)->first();

        return $card ? $this->mapCard($card) : null;
    }

    public function spreads(): array
    {
        return TarotSpread::query()
            ->with('positions')
            ->orderBy('card_count')
            ->orderBy('name')
            ->get()
            ->map(fn (TarotSpread $spread): array => $this->mapSpread($spread))
            ->all();
    }

    public function spread(string $slug): ?array
    {
        $spread = TarotSpread::query()
            ->with('positions')
            ->where('slug', $slug)
            ->first();

        return $spread ? $this->mapSpread($spread) : null;
    }

    private function mapCard(TarotCard $card): array
    {
        return [
            'slug' => $card->slug,
            'name' => $card->name,
            'arcana' => $card->arcana,
            'number' => $card->number,
            'image_path' => $card->image_path,
            'meaning_upright' => $card->meaning_upright,
            'meaning_reversed' => $card->meaning_reversed,
            'keywords_upright' => $card->keywords_upright,
            'keywords_reversed' => $card->keywords_reversed,
        ];
    }

    private function mapSpread(TarotSpread $spread): array
    {
        return [
            'slug' => $spread->slug,
            'name' => $spread->name,
            'description' => $spread->description,
            'card_count' => $spread->card_count,
            'positions' => $spread->positions->map(fn ($position): array => [
                'key' => $position->key,
                'label' => $position->label,
            ])->all(),
        ];
    }
}
