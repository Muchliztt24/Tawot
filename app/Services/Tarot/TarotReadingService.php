<?php

namespace App\Services\Tarot;

use Illuminate\Session\Store;

class TarotReadingService
{
    public function __construct(
        private readonly TarotDeckRepository $deckRepository,
    ) {
    }

    public function startReading(Store $session, string $spreadSlug): array
    {
        $spread = $this->deckRepository->spread($spreadSlug);
        $cards = $this->deckRepository->allCards();

        shuffle($cards);

        $reading = [
            'spread' => $spread,
            'deck' => array_values($cards),
            'cards' => [],
            'picked_indices' => [],
            'revealed_count' => 0,
            'question' => null,
            'ai_interpretation' => null,
            'created_at' => now()->toIso8601String(),
        ];

        $session->put($this->sessionKey($spreadSlug), $reading);

        return $reading;
    }

    public function getReading(Store $session, string $spreadSlug): ?array
    {
        return $session->get($this->sessionKey($spreadSlug));
    }

    public function resetReading(Store $session, string $spreadSlug): void
    {
        $session->forget($this->sessionKey($spreadSlug));
    }

    public function chooseCard(Store $session, string $spreadSlug, int $deckIndex): bool
    {
        $reading = $this->getReading($session, $spreadSlug);

        if (! $reading || $reading['revealed_count'] >= $reading['spread']['card_count']) {
            return false;
        }

        if (! array_key_exists($deckIndex, $reading['deck'])) {
            return false;
        }

        if (in_array($deckIndex, $reading['picked_indices'], true)) {
            return false;
        }

        $position = $reading['spread']['positions'][$reading['revealed_count']] ?? null;
        if (! $position) {
            return false;
        }

        $reading['cards'][] = $this->buildRevealedCard($reading['deck'][$deckIndex], $position);
        $reading['picked_indices'][] = $deckIndex;
        $reading['revealed_count'] = count($reading['cards']);
        $reading['ai_interpretation'] = null;
        $session->put($this->sessionKey($spreadSlug), $reading);

        return true;
    }

    public function storeAiInterpretation(Store $session, string $spreadSlug, array $interpretation): void
    {
        $reading = $this->getReading($session, $spreadSlug);

        if (! $reading) {
            return;
        }

        $reading['ai_interpretation'] = $interpretation;
        $session->put($this->sessionKey($spreadSlug), $reading);
    }

    public function storeQuestion(Store $session, string $spreadSlug, ?string $question): void
    {
        $reading = $this->getReading($session, $spreadSlug);

        if (! $reading) {
            return;
        }

        $reading['question'] = $question !== null ? trim($question) : null;
        $reading['ai_interpretation'] = null;
        $session->put($this->sessionKey($spreadSlug), $reading);
    }

    public function revealedCards(?array $reading): array
    {
        if (! $reading) {
            return [];
        }

        return array_slice($reading['cards'], 0, $reading['revealed_count']);
    }

    public function availableFanCards(?array $reading): array
    {
        if (! $reading) {
            return [];
        }

        $picked = $reading['picked_indices'] ?? [];
        $available = [];

        foreach ($reading['deck'] as $index => $card) {
            if (! in_array($index, $picked, true)) {
                $available[] = [
                    'deck_index' => $index,
                    'slug' => $card['slug'],
                    'name' => $card['name'],
                ];
            }
        }

        return $available;
    }

    public function summary(array $reading): array
    {
        if ($reading['revealed_count'] < count($reading['cards'])) {
            if ($reading['revealed_count'] < $reading['spread']['card_count']) {
                return [];
            }
        }

        $lines = [];
        foreach ($reading['cards'] as $card) {
            $lines[] = sprintf(
                '%s pada posisi %s menunjukkan %s',
                $card['name'],
                strtolower($card['position']['label']),
                lcfirst($card['meaning'])
            );
        }

        $reversedCount = collect($reading['cards'])->where('orientation', 'reversed')->count();
        $tone = $reversedCount > 0
            ? 'Ada pesan penting yang meminta kamu berhenti sebentar, jujur pada pola lama, lalu memilih langkah yang lebih sadar.'
            : 'Energi spread ini terasa terbuka, mengalir, dan mendukung kamu untuk melangkah dengan lebih percaya diri.';

        $closing = match ($reading['spread']['slug']) {
            'single-card' => 'Pesan utamanya sederhana: rawat energi kartu ini sepanjang hari dan lihat bagaimana ia berbicara dalam tindakan kecilmu.',
            'three-card' => 'Spread ini menggambarkan alur cerita yang utuh, jadi baca tiap posisi sebagai perjalanan yang saling menyambung.',
            'love-bridge' => 'Dalam konteks hubungan, spread ini menekankan keseimbangan antara perasaan, keterbukaan, dan langkah nyata.',
            default => 'Gunakan ringkasan ini sebagai cermin, bukan vonis akhir.',
        };

        return [
            $tone,
            implode('. ', $lines).'.',
            $closing,
        ];
    }

    private function sessionKey(string $spreadSlug): string
    {
        return "tarot.readings.{$spreadSlug}";
    }

    private function buildRevealedCard(array $card, array $position): array
    {
        $orientation = random_int(0, 1) === 1 ? 'upright' : 'reversed';

        return [
            'slug' => $card['slug'],
            'name' => $card['name'],
            'arcana' => $card['arcana'],
            'number' => $card['number'],
            'image_path' => $card['image_path'],
            'orientation' => $orientation,
            'position' => $position,
            'meaning' => $orientation === 'upright' ? $card['meaning_upright'] : $card['meaning_reversed'],
            'keywords' => $orientation === 'upright' ? $card['keywords_upright'] : $card['keywords_reversed'],
            'prompt' => $this->positionPrompt($position['label']),
        ];
    }

    private function positionPrompt(string $label): string
    {
        return match ($label) {
            'Energi utama' => 'Posisi ini menangkap inti pesan yang paling kuat untukmu saat ini.',
            'Masa lalu' => 'Posisi ini menunjukkan pola atau kejadian sebelumnya yang masih memengaruhi situasi sekarang.',
            'Saat ini' => 'Posisi ini membaca energi yang paling aktif di momen sekarang.',
            'Arah berikutnya' => 'Posisi ini memberi gambaran langkah atau arah yang paling mungkin terbuka berikutnya.',
            'Perasaanmu' => 'Posisi ini menyorot perasaan, kebutuhan, dan kerentanan di sisi kamu.',
            'Energi pasangan / target' => 'Posisi ini membaca kecenderungan energi dari pihak lain.',
            'Jembatan hubungan' => 'Posisi ini menunjukkan apa yang bisa menyatukan, memperjelas, atau memperbaiki hubungan.',
            'Akar jiwa' => 'Posisi ini membaca fondasi terdalam yang sedang menggerakkan reading ini.',
            'Kehendak' => 'Posisi ini menyorot niat, fokus, dan daya dorong yang sedang aktif.',
            'Pemahaman' => 'Posisi ini mengungkap cara kamu melihat, menafsirkan, atau memproses situasi.',
            'Belas kasih' => 'Posisi ini membaca ruang hati, penerimaan, dan aliran kasih yang tersedia.',
            'Kekuatan' => 'Posisi ini menampilkan daya tahan dan keberanian yang dapat kamu andalkan.',
            'Keindahan' => 'Posisi ini menunjukkan harmoni, pusat keseimbangan, dan inti integrasi.',
            'Hasrat' => 'Posisi ini menyingkap dorongan, ambisi, dan sisi liar dari perjalananmu.',
            'Komunikasi' => 'Posisi ini berbicara tentang pesan, bahasa, dan bagaimana energi bergerak keluar.',
            'Bawah sadar' => 'Posisi ini memantulkan pola tersembunyi yang berjalan di balik layar.',
            'Manifestasi' => 'Posisi ini menunjukkan hasil nyata atau pintu yang sedang terbuka di dunia luar.',
            'Aries' => 'Posisi ini menyorot keberanian awal, dorongan bertindak, dan api pembuka.',
            'Taurus' => 'Posisi ini membaca stabilitas, rasa aman, dan apa yang ingin dipertahankan.',
            'Gemini' => 'Posisi ini menunjukkan komunikasi, pilihan, dan dinamika pikiran ganda.',
            'Cancer' => 'Posisi ini menyorot rasa aman emosional, rumah, dan kebutuhan perlindungan.',
            'Leo' => 'Posisi ini membaca ekspresi diri, kebanggaan, dan cahaya personal.',
            'Virgo' => 'Posisi ini menunjukkan detail, penyembuhan, dan hal-hal yang perlu dirapikan.',
            'Libra' => 'Posisi ini menyorot hubungan, keseimbangan, dan keputusan yang adil.',
            'Scorpio' => 'Posisi ini membaca intensitas, transformasi, dan emosi terdalam.',
            'Sagittarius' => 'Posisi ini memperlihatkan arah, keyakinan, dan petualangan batin.',
            'Capricorn' => 'Posisi ini menunjukkan struktur, tanggung jawab, dan pendakian tujuan.',
            'Aquarius' => 'Posisi ini membaca visi, kebebasan, dan pola yang tidak biasa.',
            'Pisces' => 'Posisi ini menyorot intuisi, mimpi, dan pelepasan batin.',
            'Awal perjalanan' => 'Posisi ini membaca titik berangkat dan energi yang kamu bawa ke perjalanan ini.',
            'Bekal batin' => 'Posisi ini menunjukkan kekuatan batin yang akan membantumu menyeberang.',
            'Rintangan' => 'Posisi ini mengungkap tantangan utama yang perlu dilewati dengan sadar.',
            'Pelindung' => 'Posisi ini membaca bantuan, perlindungan, atau energi penjaga di sekitar situasi.',
            'Tujuan aman' => 'Posisi ini menunjukkan seperti apa kondisi aman atau tenang yang sedang kamu cari.',
            'Situasi inti' => 'Posisi ini memperlihatkan jantung persoalan dalam reading ini.',
            'Tantangan silang' => 'Posisi ini menunjukkan hambatan yang menekan atau membentuk situasi inti.',
            'Fondasi' => 'Posisi ini mengungkap akar bawah permukaan dari situasi saat ini.',
            'Mahkota pikiran' => 'Posisi ini membaca harapan, ide, atau arah yang ada di benakmu.',
            'Masa lampau dekat' => 'Posisi ini menampilkan energi yang baru saja berlalu namun masih terasa.',
            'Masa depan dekat' => 'Posisi ini memberi petunjuk tentang pergeseran yang segera datang.',
            'Dirimu' => 'Posisi ini menggambarkan sikap, kondisi, atau energi pribadimu dalam situasi ini.',
            'Lingkungan' => 'Posisi ini membaca pengaruh orang lain dan situasi sekitar.',
            'Harapan dan ketakutan' => 'Posisi ini memantulkan dua sisi batin yang saling tarik menarik.',
            'Hasil' => 'Posisi ini menunjukkan kecenderungan hasil bila energi saat ini terus berjalan.',
            default => 'Posisi ini menambahkan lapisan makna khusus untuk reading ini.',
        };
    }
}
