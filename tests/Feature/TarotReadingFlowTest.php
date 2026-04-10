<?php

namespace Tests\Feature;

use Database\Seeders\TarotSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TarotReadingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(TarotSeeder::class);
    }

    public function test_home_page_renders_database_spreads(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Tarot Fun Reading');
        $response->assertSee('One Card Insight');
        $response->assertSee('Love Bridge');
        $response->assertSee('Celtic Cross');
        $response->assertSee('Mind Body Spirit');
        $response->assertSee('The Tetraktys');
    }

    public function test_shuffle_creates_unique_cards_for_three_card_spread(): void
    {
        $this->post('/reading/three-card/shuffle')
            ->assertRedirect('/reading/three-card');

        $reading = session('tarot.readings.three-card');

        $this->assertNotNull($reading);
        $this->assertCount(78, $reading['deck']);
        $this->assertCount(0, $reading['cards']);
        $this->assertSame(0, $reading['revealed_count']);
        $this->assertCount(78, array_unique(array_column($reading['deck'], 'slug')));
    }

    public function test_choose_keeps_same_deck_and_reveals_progressively(): void
    {
        $this->post('/reading/love-bridge/shuffle');
        $initial = session('tarot.readings.love-bridge');

        $this->post('/reading/love-bridge/choose', ['deck_index' => 0])->assertRedirect('/reading/love-bridge#mystic-spread');
        $this->post('/reading/love-bridge/choose', ['deck_index' => 5])->assertRedirect('/reading/love-bridge#mystic-spread');

        $updated = session('tarot.readings.love-bridge');

        $this->assertSame(2, $updated['revealed_count']);
        $this->assertSame(array_column($initial['deck'], 'slug'), array_column($updated['deck'], 'slug'));
        $this->assertSame([0, 5], $updated['picked_indices']);
        $this->assertContains($updated['cards'][0]['orientation'], ['upright', 'reversed']);
        $this->assertContains($updated['cards'][1]['orientation'], ['upright', 'reversed']);
    }

    public function test_completed_reading_shows_summary(): void
    {
        $this->post('/reading/single-card/shuffle');
        $this->post('/reading/single-card/choose', ['deck_index' => 0]);

        $response = $this->get('/reading/single-card');

        $response->assertOk();
        $response->assertSee('Interpretasi Akhir');
        $response->assertSee('Pesan utamanya sederhana');
    }

    public function test_invalid_duplicate_choice_is_rejected(): void
    {
        $this->post('/reading/safe-passage/shuffle');
        $this->post('/reading/safe-passage/choose', ['deck_index' => 2]);
        $this->post('/reading/safe-passage/choose', ['deck_index' => 2]);

        $reading = session('tarot.readings.safe-passage');

        $this->assertSame(1, $reading['revealed_count']);
        $this->assertSame([2], $reading['picked_indices']);
    }
}
