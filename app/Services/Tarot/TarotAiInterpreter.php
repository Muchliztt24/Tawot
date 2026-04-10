<?php

namespace App\Services\Tarot;

use Illuminate\Support\Facades\Http;
use Throwable;

class TarotAiInterpreter
{
    private const DEFAULT_MODEL = 'Qwen/Qwen2.5-7B-Instruct';

    public function interpretReading(array $reading): array
    {
        if (empty($reading['cards'])) {
            return $this->fallbackInterpretation($reading);
        }

        $token = (string) config('services.huggingface.token');
        $model = (string) config('services.huggingface.model', self::DEFAULT_MODEL);
        $baseUrl = rtrim((string) config('services.huggingface.base_url', 'https://router.huggingface.co/v1'), '/');

        if ($token === '') {
            return $this->fallbackInterpretation($reading);
        }

        try {
            $response = Http::acceptJson()
                ->withToken($token)
                ->timeout((int) config('services.huggingface.timeout', 25))
                ->post($baseUrl.'/chat/completions', [
                    'model' => $model,
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => $this->systemPrompt(),
                        ],
                        [
                            'role' => 'user',
                            'content' => $this->buildUserPrompt($reading),
                        ],
                    ],
                    'temperature' => 0.9,
                    'max_tokens' => 650,
                ])
                ->throw();

            $content = trim((string) data_get($response->json(), 'choices.0.message.content', ''));

            if ($content === '') {
                return $this->fallbackInterpretation($reading);
            }

            return [
                'content' => $content,
                'source' => 'huggingface',
                'model' => $model,
                'generated_at' => now()->toIso8601String(),
            ];
        } catch (Throwable) {
            return $this->fallbackInterpretation($reading);
        }
    }

    private function systemPrompt(): string
    {
        return implode("\n", [
            'Kamu adalah interpreter tarot yang puitis, hangat, reflektif, dan konsisten.',
            'Tulis dalam bahasa Indonesia.',
            'Gunakan makna kartu yang diberikan, jangan mengarang arti dasar yang bertentangan.',
            'Jangan mengklaim kepastian mutlak tentang masa depan.',
            'Jangan terdengar seperti chatbot teknis.',
            'Format jawaban dalam 4 paragraf pendek:',
            '1. Inti energi spread.',
            '2. Pola yang sedang bekerja dari kartu-kartu yang muncul.',
            '3. Hal yang perlu disadari atau diwaspadai.',
            '4. Langkah reflektif yang lembut namun konkret.',
        ]);
    }

    private function buildUserPrompt(array $reading): string
    {
        $cards = collect($reading['cards'])
            ->map(function (array $card, int $index): string {
                return sprintf(
                    "%d. %s (%s) pada posisi %s\nMakna: %s\nKeywords: %s\nPrompt posisi: %s",
                    $index + 1,
                    $card['name'],
                    strtoupper($card['orientation']),
                    $card['position']['label'],
                    $card['meaning'],
                    implode(', ', $card['keywords'] ?? []),
                    $card['prompt'] ?? '-'
                );
            })
            ->implode("\n\n");

        return implode("\n\n", [
            'Buat interpretasi tarot yang detail, misterius, dan tetap mudah dipahami.',
            'Gunakan data lokal berikut sebagai fondasi utama.',
            'Pertanyaan user: '.($reading['question'] ?? '-'),
            'Spread: '.($reading['spread']['name'] ?? 'Tarot Reading'),
            'Deskripsi spread: '.($reading['spread']['description'] ?? '-'),
            'Daftar kartu:',
            $cards,
            'Batasan:',
            '- Panjang sekitar 220-320 kata.',
            '- Jangan menyebut "sebagai AI".',
            '- Jangan memberi kepastian absolut.',
            '- Fokus pada refleksi, arah energi, dan tindakan sadar.',
        ]);
    }

    private function fallbackInterpretation(array $reading): array
    {
        $cards = $reading['cards'] ?? [];
        $spreadName = $reading['spread']['name'] ?? 'reading ini';
        $question = trim((string) ($reading['question'] ?? ''));
        $reversedCount = collect($cards)->where('orientation', 'reversed')->count();
        $uprightCount = count($cards) - $reversedCount;

        $energy = $reversedCount > $uprightCount
            ? 'Energi '.strtolower($spreadName).' terasa seperti kabut yang memintamu melambat. Ada pesan-pesan yang belum selesai, pola yang perlu dibaca ulang, dan bagian batin yang meminta kejujuran lebih dalam sebelum langkah berikutnya diambil.'
            : 'Energi '.strtolower($spreadName).' bergerak cukup terbuka. Kartu-kartu yang hadir memberi kesan bahwa jalan tidak sepenuhnya mudah, namun alirannya mendukung pertumbuhan jika kamu mau merespons dengan sadar dan tenang.';

        $questionFocus = $question !== ''
            ? 'Pertanyaan yang kamu bawa, yaitu "'.$question.'", membuat spread ini terasa lebih terarah: kartu-kartu tidak hanya bicara tentang nasib, tetapi tentang bagaimana tema itu sedang hidup di pengalamanmu sekarang.'
            : null;

        $pattern = collect($cards)
            ->map(fn (array $card): string => sprintf(
                '%s di posisi %s membawa tema %s',
                $card['name'],
                strtolower($card['position']['label']),
                lcfirst($card['meaning'])
            ))
            ->implode('. ');

        $warning = $reversedCount > 0
            ? 'Yang perlu diwaspadai adalah kecenderungan memaksakan jawaban terlalu cepat. Kartu reversed dalam spread ini mengisyaratkan bahwa sebagian pelajaran muncul justru ketika kamu berhenti mengontrol semuanya dan mulai mendengarkan sinyal yang lebih halus.'
            : 'Yang perlu dijaga adalah konsistensi. Ketika banyak energi upright muncul, tantangannya sering bukan kurangnya peluang, melainkan bagaimana kamu menampung peluang itu tanpa kehilangan pusat diri.';

        $guidance = 'Langkah reflektif terbaik saat ini adalah membaca ulang tiap posisi sebagai satu cerita utuh. Perhatikan kartu mana yang terasa paling menusuk hati, lalu tanyakan: bagian hidup mana yang sedang meminta keberanian, kejujuran, atau pelepasan. Dari sana, biarkan spread ini menjadi cermin yang lembut, bukan vonis yang kaku.';

        return [
            'content' => implode("\n\n", array_filter([
                $energy,
                $questionFocus,
                $pattern !== '' ? $pattern.'.' : null,
                $warning,
                $guidance,
            ])),
            'source' => 'fallback',
            'model' => self::DEFAULT_MODEL,
            'generated_at' => now()->toIso8601String(),
        ];
    }
}
