<?php

namespace Tests\Unit;

use App\Services\Tarot\TarotDeckRepository;
use Database\Seeders\TarotSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TarotDeckRepositoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(TarotSeeder::class);
    }

    public function test_repository_returns_full_rider_waite_deck_from_database(): void
    {
        $repository = app(TarotDeckRepository::class);
        $cards = $repository->allCards();

        $this->assertCount(78, $cards);
        $this->assertSame(78, count(array_unique(array_column($cards, 'slug'))));
        $this->assertSame('The Fool', $repository->card('the-fool')['name']);
        $this->assertSame(14, count($repository->spreads()));
    }
}
