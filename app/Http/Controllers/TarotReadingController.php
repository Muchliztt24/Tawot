<?php

namespace App\Http\Controllers;

use App\Services\Tarot\TarotAiInterpreter;
use App\Services\Tarot\TarotDeckRepository;
use App\Services\Tarot\TarotReadingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TarotReadingController extends Controller
{
    public function __construct(
        private readonly TarotDeckRepository $deckRepository,
        private readonly TarotReadingService $readingService,
        private readonly TarotAiInterpreter $aiInterpreter,
    ) {
    }

    public function index(): View
    {
        $cards = $this->deckRepository->allCards();

        return view('tarot.index', [
            'spreads' => $this->deckRepository->spreads(),
            'deckCount' => count($cards),
            'featuredCards' => array_slice($cards, 0, 6),
        ]);
    }

    public function show(Request $request, string $spread): View
    {
        $spreadConfig = $this->deckRepository->spread($spread);
        abort_unless($spreadConfig, 404);

        $reading = $this->readingService->getReading($request->session(), $spread);

        return view('tarot.reading', [
            'spread' => $spreadConfig,
            'reading' => $reading,
            'revealedCards' => $this->readingService->revealedCards($reading),
            'availableFanCards' => $this->readingService->availableFanCards($reading),
            'remainingCards' => $reading ? max(0, $spreadConfig['card_count'] - $reading['revealed_count']) : $spreadConfig['card_count'],
            'summary' => $reading ? $this->readingService->summary($reading) : [],
            'aiInterpretation' => $reading['ai_interpretation'] ?? null,
        ]);
    }

    public function shuffle(Request $request, string $spread): RedirectResponse
    {
        abort_unless($this->deckRepository->spread($spread), 404);

        $this->readingService->startReading($request->session(), $spread);

        return redirect()
            ->route('reading.show', $spread)
            ->with('status', 'Deck sudah di-shuffle. Sekarang buka kartu satu per satu.');
    }

    public function choose(Request $request, string $spread): RedirectResponse
    {
        abort_unless($this->deckRepository->spread($spread), 404);

        $request->validate([
            'deck_index' => ['required', 'integer', 'min:0'],
        ]);

        $revealed = $this->readingService->chooseCard(
            $request->session(),
            $spread,
            (int) $request->integer('deck_index')
        );

        $status = $revealed
            ? 'Kartu pilihanmu sudah terbuka. Kalau spread belum penuh, pilih kartu berikutnya.'
            : 'Pilihan itu tidak bisa dipakai. Coba pilih kartu lain yang masih tertutup.';

        if ($revealed) {
            $reading = $this->readingService->getReading($request->session(), $spread);
            $isComplete = $reading && ($reading['revealed_count'] ?? 0) >= ($reading['spread']['card_count'] ?? PHP_INT_MAX);

            if ($isComplete && empty($reading['ai_interpretation'])) {
                $interpretation = $this->aiInterpreter->interpretReading($reading);
                $this->readingService->storeAiInterpretation($request->session(), $spread, $interpretation);
                $status = $interpretation['source'] === 'huggingface'
                    ? 'Kartu terakhir sudah terbuka dan interpretasi AI otomatis berhasil dibuat.'
                    : 'Kartu terakhir sudah terbuka. Interpretasi otomatis memakai fallback lokal karena model utama belum tersedia.';
            }
        }

        return redirect()
            ->to(route('reading.show', $spread).'#mystic-spread')
            ->with('status', $status)
            ->with('card_revealed', $revealed);
    }

    public function question(Request $request, string $spread): RedirectResponse
    {
        abort_unless($this->deckRepository->spread($spread), 404);

        $request->validate([
            'question' => ['nullable', 'string', 'max:500'],
        ]);

        $reading = $this->readingService->getReading($request->session(), $spread);

        if (! $reading) {
            return redirect()
                ->route('reading.show', $spread)
                ->with('status', 'Shuffle deck dulu sebelum menyimpan pertanyaan untuk reading ini.');
        }

        $question = trim((string) $request->input('question', ''));
        $this->readingService->storeQuestion($request->session(), $spread, $question !== '' ? $question : null);

        $updatedReading = $this->readingService->getReading($request->session(), $spread);
        $isComplete = $updatedReading && ($updatedReading['revealed_count'] ?? 0) >= ($updatedReading['spread']['card_count'] ?? PHP_INT_MAX);

        if ($isComplete) {
            $interpretation = $this->aiInterpreter->interpretReading($updatedReading);
            $this->readingService->storeAiInterpretation($request->session(), $spread, $interpretation);

            return redirect()
                ->to(route('reading.show', $spread).'#ai-interpretation')
                ->with('status', $interpretation['source'] === 'huggingface'
                    ? 'Pertanyaan disimpan dan interpretasi AI diperbarui otomatis.'
                    : 'Pertanyaan disimpan. Interpretasi diperbarui lewat fallback lokal karena model utama belum tersedia.');
        }

        return redirect()
            ->to(route('reading.show', $spread).'#reading-question')
            ->with('status', $question !== ''
                ? 'Pertanyaanmu sudah disimpan. Nanti AI akan memakainya untuk membaca spread dengan lebih personal.'
                : 'Pertanyaan reading dikosongkan. Interpretasi berikutnya akan memakai konteks kartu saja.');
    }

    public function reset(Request $request, string $spread): RedirectResponse
    {
        abort_unless($this->deckRepository->spread($spread), 404);

        $this->readingService->resetReading($request->session(), $spread);

        return redirect()
            ->route('reading.show', $spread)
            ->with('status', 'Reading di-reset. Kamu bisa shuffle ulang kapan saja.');
    }
}
