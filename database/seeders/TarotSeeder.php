<?php

namespace Database\Seeders;

use App\Models\TarotCard;
use App\Models\TarotSpread;
use Illuminate\Database\Seeder;

class TarotSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('tarot.cards', []) as $card) {
            TarotCard::updateOrCreate(
                ['slug' => $card['slug']],
                $card
            );
        }

        foreach (config('tarot.spreads', []) as $spreadConfig) {
            $spread = TarotSpread::updateOrCreate(
                ['slug' => $spreadConfig['slug']],
                [
                    'name' => $spreadConfig['name'],
                    'description' => $spreadConfig['description'],
                    'card_count' => $spreadConfig['card_count'],
                ]
            );

            $spread->positions()->delete();

            foreach ($spreadConfig['positions'] as $index => $position) {
                $spread->positions()->create([
                    'key' => $position['key'],
                    'label' => $position['label'],
                    'position_index' => $index,
                ]);
            }
        }
    }
}
