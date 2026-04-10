<?php

namespace App\Http\Controllers;

use App\Services\Tarot\TarotAiInterpreter;
use App\Services\Tarot\TarotDeckRepository;
use App\Services\Tarot\TarotReadingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TarotAiReadingController extends Controller
{
    public function __construct(
        private readonly TarotDeckRepository $deckRepository,
        private readonly TarotReadingService $readingService,
        private readonly TarotAiInterpreter $aiInterpreter,
    ) {
    }

    public function interpret(Request $request, string $spread): RedirectResponse
    {
        abort_unless($this->deckRepository->spread($spread), 404);

        $reading = $this->readingService->getReading($request->session(), $spread);

        if (! $reading || ($reading['revealed_count'] ?? 0) === 0) {
            return redirect()
                ->route('reading.show', $spread)
                ->with('status', 'Buka minimal satu kartu dulu sebelum meminta interpretasi AI.');
        }

        $interpretation = $this->aiInterpreter->interpretReading($reading);
        $this->readingService->storeAiInterpretation($request->session(), $spread, $interpretation);

        return redirect()
            ->to(route('reading.show', $spread).'#ai-interpretation')
            ->with('status', $interpretation['source'] === 'huggingface'
                ? 'Interpretasi AI berhasil ditarik dari model tarot naratif.'
                : 'Interpretasi AI memakai fallback lokal karena token atau respons model belum tersedia.');
    }
}
