@extends('layouts.app', ['title' => $spread['name'].' | Tawot'])

@section('content')
    <div
        class="container py-4 py-lg-5"
        data-reading-page
        data-reveal-chime="{{ session('card_revealed') ? 'true' : 'false' }}"
    >
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
            <a href="{{ route('home') }}" class="btn btn-outline-light rounded-pill px-4">Kembali ke spread</a>
            <div class="d-flex flex-wrap gap-2">
                <span class="meta-pill rounded-pill px-3 py-2">{{ $spread['card_count'] }} kartu</span>
                <span class="meta-pill rounded-pill px-3 py-2">{{ count($revealedCards) }} terbuka</span>
                <span class="meta-pill rounded-pill px-3 py-2">{{ $remainingCards }} tersisa</span>
            </div>
        </div>

        @if (session('status'))
            <div class="alert alert-warning border-0 rounded-4 shadow-sm mb-4">{{ session('status') }}</div>
        @endif

        <section class="hero-shell rounded-5 p-4 p-lg-5 mb-4">
            <div class="row g-4 align-items-center">
                <div class="col-lg-7">
                    <p class="text-uppercase hero-kicker mb-2">Spread Reading</p>
                    <h1 class="display-4 tarot-title mb-3">{{ $spread['name'] }}</h1>
                    <p class="lead tarot-copy mb-0">{{ $spread['description'] }}</p>
                </div>
                <div class="col-lg-5">
                    <div class="rounded-5 deck-panel p-4">
                        <h2 class="h3 tarot-card-title mb-3">Shuffle dan pilih sendiri</h2>
                        <p class="tarot-copy mb-3">
                            Setelah deck di-shuffle, kartu disusun tertutup dan kamu yang memilih kartunya sendiri.
                            Saat kamu menekan <strong>Choose</strong>, baru orientasi kartu akan diacak menjadi
                            <strong>upright</strong> atau <strong>reversed</strong>, sehingga ruang hasilnya tetap 156 kombinasi.
                        </p>

                        <div class="row g-3 align-items-center">
                            <div class="col-sm-5 text-center">
                                <img class="img-fluid deck-preview" src="{{ asset('assets/tarot/card-back.svg') }}" alt="Belakang kartu tarot">
                            </div>
                            <div class="col-sm-7">
                                <div class="d-grid gap-2">
                                    <form method="POST" action="{{ route('reading.shuffle', $spread['slug']) }}" data-loading-submit>
                                        @csrf
                                        <button class="btn btn-warning w-100 rounded-pill fw-bold py-3" type="submit" data-shuffle-button>
                                            {{ $reading ? 'Shuffle ulang deck' : 'Shuffle deck sekarang' }}
                                        </button>
                                    </form>

                                    <form method="POST" action="{{ route('reading.reset', $spread['slug']) }}" data-loading-submit>
                                        @csrf
                                        <button class="btn btn-outline-light w-100 rounded-pill fw-bold py-3" type="submit" @disabled(! $reading)>
                                            Reset reading
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="spread-card rounded-5 p-4 mb-4" id="reading-question">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 align-items-lg-start mb-3">
                <div>
                    <p class="text-uppercase hero-kicker mb-2">Reading Question</p>
                    <h2 class="h3 tarot-card-title mb-1">Tulis pertanyaan atau fokus batinmu</h2>
                    <p class="tarot-copy mb-0">Pertanyaan ini akan dipakai AI untuk membuat interpretasi yang lebih personal. Kalau spread sudah lengkap, menyimpan pertanyaan akan langsung memperbarui bacaan AI.</p>
                </div>
                @if ($reading && ! empty($reading['question']))
                    <span class="meta-pill rounded-pill px-3 py-2">Pertanyaan tersimpan</span>
                @endif
            </div>

            <form method="POST" action="{{ route('reading.question', $spread['slug']) }}" class="d-grid gap-3" data-loading-submit>
                @csrf
                <textarea
                    name="question"
                    rows="3"
                    class="form-control bg-transparent text-light border-warning-subtle rounded-4 px-4 py-3"
                    placeholder="Contoh: Apa yang sebenarnya sedang menghambat hubungan atau karierku saat ini?"
                    @disabled(! $reading)
                >{{ old('question', $reading['question'] ?? '') }}</textarea>
                <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 align-items-lg-center">
                    <p class="tarot-copy small mb-0">
                        @if ($reading)
                            Pertanyaan bisa diubah kapan saja. Saat diubah, interpretasi AI lama akan diganti agar tetap selaras.
                        @else
                            Shuffle deck dulu supaya pertanyaan ini tersimpan ke reading yang aktif.
                        @endif
                    </p>
                    <button class="btn btn-outline-light rounded-pill fw-bold px-4 py-3 align-self-start align-self-lg-auto" type="submit" @disabled(! $reading)>
                        Simpan pertanyaan
                    </button>
                </div>
            </form>
        </section>

        <section class="spread-card rounded-5 p-4 mb-4" id="mystic-spread">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 align-items-lg-center mb-3">
                <div>
                    <p class="text-uppercase hero-kicker mb-2">Mystic Spread Layout</p>
                    <h2 class="h3 tarot-card-title mb-1">Susunan kartu mengikuti bentuk spread aslinya</h2>
                    <p class="tarot-copy mb-0">Board ini menampilkan posisi ritual spread. Kartu yang belum dipilih tetap tertutup, lalu detail maknanya ada di bagian bawah.</p>
                </div>
                <span class="meta-pill rounded-pill px-3 py-2">
                    {{ count($revealedCards) }} / {{ $spread['card_count'] }} slot terbuka
                </span>
            </div>
            <div class="progress tarot-progress" role="progressbar" aria-valuenow="{{ count($revealedCards) }}" aria-valuemin="0" aria-valuemax="{{ $spread['card_count'] }}">
                <div class="progress-bar" style="width: {{ ($spread['card_count'] > 0 ? (count($revealedCards) / $spread['card_count']) * 100 : 0) }}%"></div>
            </div>

            <div class="spread-board-shell mt-4">
                <div class="spread-board-hint">Scroll untuk melihat seluruh susunan spread</div>
                <div class="spread-board-scroll">
                    <div class="spread-board spread-layout--{{ $spread['slug'] }}">
                        <svg class="spread-energy" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                            <path class="spread-energy__path spread-energy__path--base" data-energy-path="base"></path>
                            <path class="spread-energy__path spread-energy__path--active" data-energy-path="active"></path>
                        </svg>
                        @foreach ($spread['positions'] as $index => $position)
                            @php $card = $revealedCards[$index] ?? null; @endphp
                            <article
                                class="spread-node spread-node--{{ $index + 1 }} {{ $card ? 'is-open' : 'is-hidden' }} {{ $card && $index === count($revealedCards) - 1 ? 'is-latest-open' : '' }}"
                                data-node-index="{{ $index + 1 }}"
                                data-node-state="{{ $card ? 'open' : 'hidden' }}"
                                data-orientation="{{ $card['orientation'] ?? 'hidden' }}"
                            >
                                <div class="spread-node__number">{{ $index + 1 }}</div>
                                <div class="spread-node__magic {{ $card ? 'is-'.$card['orientation'] : '' }}" aria-hidden="true">
                                    <span></span>
                                    <span></span>
                                    <span></span>
                                    <span></span>
                                    <span></span>
                                    <span></span>
                                </div>
                                <div class="spread-node__card {{ $card && $card['orientation'] === 'reversed' ? 'is-reversed' : '' }}">
                                    <img
                                        class="img-fluid rounded-4 shadow"
                                        src="{{ asset($card['image_path'] ?? 'assets/tarot/card-back.svg') }}"
                                        alt="{{ $card['name'] ?? 'Kartu tertutup' }}"
                                        onerror="this.onerror=null;this.src='{{ asset('assets/tarot/fallback-card.svg') }}';"
                                    >
                                </div>
                                <div class="spread-node__label">{{ $position['label'] }}</div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </div>

            @if ($summary)
                <div class="spread-omen mt-4">
                    <div class="spread-omen__smoke" aria-hidden="true">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                    <div class="spread-omen__stars" aria-hidden="true">
                        <span></span>
                        <span></span>
                        <span></span>
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                    <p class="text-uppercase hero-kicker mb-2">Ritual Selesai</p>
                    <h2 class="tarot-section-title mb-3">Kabut telah menyingkap bisikan nasibmu.</h2>
                    <p class="tarot-copy mb-0">
                        Spread ini tidak sekadar menunjukkan kartu, melainkan menurunkan pertanda.
                        Dengarkan yang lirih, sebab jawaban terbesar sering datang seperti cahaya bintang:
                        halus, jauh, namun tak pernah keliru menuju hatimu.
                    </p>
                </div>
            @endif
        </section>

        <section class="spread-card rounded-5 p-4 mb-4">
            <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 align-items-lg-center mb-3">
                <div>
                    <p class="text-uppercase hero-kicker mb-2">Card Selection</p>
                    <h2 class="h3 tarot-card-title mb-1">Pilih kartu dari hamparan deck</h2>
                    <p class="tarot-copy mb-0">
                        @if (! $reading)
                            Shuffle deck dulu untuk menampilkan kartu-kartu tertutup.
                        @elseif ($remainingCards > 0)
                            Pilihan berikutnya akan mengisi posisi <strong>{{ $spread['positions'][count($revealedCards)]['label'] }}</strong>.
                        @else
                            Semua slot untuk spread ini sudah terisi.
                        @endif
                    </p>
                </div>
                @if ($reading)
                    <span class="meta-pill rounded-pill px-3 py-2">{{ count($availableFanCards) }} kartu tertutup masih tersedia</span>
                @endif
            </div>

            @if ($reading)
                <div class="fan-wrap">
                    <div class="fan-strip" data-fan-strip>
                        @foreach ($availableFanCards as $fanIndex => $fanCard)
                            @php
                                $total = max(count($availableFanCards) - 1, 1);
                                $rotation = -32 + (($fanIndex / $total) * 64);
                                $lift = abs($rotation) < 8 ? 0 : min(abs($rotation) * 0.7, 18);
                            @endphp
                            <button
                                type="button"
                                class="fan-card-button {{ $remainingCards === 0 ? 'disabled' : '' }}"
                                style="--fan-rotation: {{ $rotation }}deg; --fan-lift: {{ $lift }}px;"
                                data-bs-toggle="modal"
                                data-bs-target="#chooseCardModal"
                                data-deck-index="{{ $fanCard['deck_index'] }}"
                                data-position-label="{{ $spread['positions'][count($revealedCards)]['label'] ?? '' }}"
                                @disabled($remainingCards === 0)
                            >
                                <img src="{{ asset('assets/tarot/card-back.svg') }}" alt="Kartu tarot tertutup misterius">
                            </button>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="empty-fan rounded-5 text-center py-5">
                    <img class="img-fluid deck-preview mb-3 mx-auto" src="{{ asset('assets/tarot/card-back.svg') }}" alt="Belakang kartu tarot">
                    <p class="tarot-copy mb-0">Tekan shuffle untuk menampilkan kartu berjajar dan mulai memilih.</p>
                </div>
            @endif
        </section>

        <section class="row g-4 mb-4">
            @foreach ($spread['positions'] as $index => $position)
                @php $card = $revealedCards[$index] ?? null; @endphp
                <div class="col-lg-4 col-md-6">
                    <article class="spread-card h-100 rounded-5 p-4 {{ $card ? 'slot-open' : 'slot-hidden' }}">
                        <p class="text-uppercase hero-kicker mb-2">{{ $position['label'] }}</p>
                        <p class="tarot-copy small mb-3">
                            {{ $card['prompt'] ?? 'Kartu di posisi ini masih tertutup. Pilih kartu dari hamparan deck untuk membuka pesannya.' }}
                        </p>

                        <div class="card-frame mx-auto mb-4 {{ $card && $card['orientation'] === 'reversed' ? 'is-reversed' : '' }}">
                            <img
                                class="img-fluid rounded-4 shadow"
                                src="{{ asset($card['image_path'] ?? 'assets/tarot/card-back.svg') }}"
                                alt="{{ $card['name'] ?? 'Kartu tertutup' }}"
                                onerror="this.onerror=null;this.src='{{ asset('assets/tarot/fallback-card.svg') }}';"
                            >
                        </div>

                        @if ($card)
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                <h3 class="tarot-card-title mb-0">{{ $card['name'] }}</h3>
                                <span class="badge rounded-pill {{ $card['orientation'] === 'upright' ? 'text-bg-info' : 'text-bg-danger' }}">
                                    {{ strtoupper($card['orientation']) }}
                                </span>
                            </div>

                            <p class="tarot-copy mb-3">{{ $card['meaning'] }}</p>

                            <div class="d-flex flex-wrap gap-2">
                                @foreach ($card['keywords'] as $keyword)
                                    <span class="keyword-pill rounded-pill px-3 py-2">{{ $keyword }}</span>
                                @endforeach
                            </div>
                        @else
                            <div class="text-center py-2">
                                <img class="img-fluid rounded-4 opacity-75" src="{{ asset('assets/tarot/card-back.svg') }}" alt="Kartu tarot tertutup">
                            </div>
                        @endif
                    </article>
                </div>
            @endforeach
        </section>

        @if ($summary)
            <section class="summary-box rounded-5 p-4 p-lg-5" id="summary-panel">
                <p class="text-uppercase hero-kicker mb-2">Interpretasi Akhir</p>
                <h2 class="tarot-section-title mb-3">Benang merah reading kamu</h2>
                <div class="d-grid gap-3">
                    @foreach ($summary as $line)
                        <p class="tarot-copy mb-0">{{ $line }}</p>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($reading && count($revealedCards) > 0)
            <section class="spread-card rounded-5 p-4 p-lg-5 mt-4" id="ai-interpretation">
                <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 align-items-lg-start mb-4">
                    <div>
                        <p class="text-uppercase hero-kicker mb-2">AI Interpretation</p>
                        <h2 class="tarot-section-title mb-2">Pembacaan naratif yang lebih detail</h2>
                        <p class="tarot-copy mb-0">
                            Tawot memakai model <strong>Qwen/Qwen2.5-7B-Instruct</strong> sebagai target utama, lalu turun ke fallback lokal bila token atau respons model tidak tersedia. Saat spread sudah penuh, interpretasi ini akan dibuat otomatis.
                        </p>
                    </div>
                    <form method="POST" action="{{ route('reading.interpret', $spread['slug']) }}" data-loading-submit>
                        @csrf
                        <button class="btn btn-warning rounded-pill fw-bold px-4 py-3" type="submit">
                            {{ $aiInterpretation ? 'Tarik ulang interpretasi AI' : 'Buat interpretasi AI' }}
                        </button>
                    </form>
                </div>

                @if ($aiInterpretation)
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <span class="meta-pill rounded-pill px-3 py-2">Sumber: {{ $aiInterpretation['source'] === 'huggingface' ? 'Hugging Face' : 'Fallback lokal' }}</span>
                        <span class="meta-pill rounded-pill px-3 py-2">Model target: {{ $aiInterpretation['model'] ?? 'Qwen/Qwen2.5-7B-Instruct' }}</span>
                        @if (! empty($reading['question']))
                            <span class="meta-pill rounded-pill px-3 py-2">Dengan fokus pertanyaan pribadi</span>
                        @endif
                    </div>
                    <div class="d-grid gap-3">
                        @foreach (preg_split("/\n{2,}/", trim($aiInterpretation['content'])) as $paragraph)
                            <p class="tarot-copy mb-0">{{ trim($paragraph) }}</p>
                        @endforeach
                    </div>
                @else
                    <div class="empty-fan rounded-5 text-center py-4 px-4">
                        <p class="tarot-copy mb-0">
                            @if ($remainingCards === 0)
                                Spread sudah lengkap. Tekan tombol di atas kalau kamu ingin menarik ulang interpretasi secara manual.
                            @else
                                Interpretasi AI akan dibuat otomatis saat semua slot spread sudah terisi. Kamu juga tetap bisa menariknya manual kapan saja.
                            @endif
                        </p>
                    </div>
                @endif
            </section>
        @endif
    </div>

    <div class="modal fade" id="chooseCardModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content tarot-modal rounded-5 border-0">
                <div class="modal-body p-4 p-lg-5 text-center">
                    <p class="text-uppercase hero-kicker mb-2">Confirm Choice</p>
                    <h2 class="tarot-card-title mb-3" data-modal-title>Pilih kartu ini?</h2>
                    <p class="tarot-copy mb-4" data-modal-copy>
                        Kartu ini akan dibuka untuk posisi berikutnya di spread kamu.
                    </p>

                    <div class="card-frame mx-auto mb-4">
                        <img class="img-fluid rounded-4 shadow" src="{{ asset('assets/tarot/card-back.svg') }}" alt="Kartu tertutup pilihan">
                    </div>

                    <form method="POST" action="{{ route('reading.choose', $spread['slug']) }}" class="d-grid gap-2" data-loading-submit>
                        @csrf
                        <input type="hidden" name="deck_index" id="modalDeckIndex">
                        <button type="submit" class="btn btn-warning rounded-pill fw-bold py-3">Choose</button>
                        <button type="button" class="btn btn-outline-light rounded-pill fw-bold py-3" data-bs-dismiss="modal">Refuse</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
