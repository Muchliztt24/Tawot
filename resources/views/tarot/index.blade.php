@extends('layouts.app', ['title' => 'Tawot | Tarot Fun'])

@section('content')
    <div class="container py-4 py-lg-5">
        <section class="hero-shell rounded-5 p-4 p-lg-5 mb-4 mb-lg-5">
            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-lg-7">
                    <p class="text-uppercase hero-kicker mb-3">Tarot Fun Reading</p>
                    <h1 class="display-3 tarot-title mb-3">Pilih spread, shuffle deck, lalu buka pesan semesta satu kartu demi satu kartu.</h1>
                    <p class="lead tarot-copy mb-4">
                        Web ini memakai deck Rider-Waite 78 kartu dengan dua orientasi energi:
                        <strong>upright</strong> dan <strong>reversed</strong>. Artinya, ada
                        <strong>{{ $deckCount * 2 }} kemungkinan kartu-orientasi</strong> yang bisa muncul dalam reading kamu.
                    </p>

                    <div class="row g-3">
                        <div class="col-sm-4">
                            <div class="stat-box rounded-4 p-3 h-100">
                                <div class="stat-number">{{ $deckCount }}</div>
                                <div class="stat-label">kartu tarot</div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="stat-box rounded-4 p-3 h-100">
                                <div class="stat-number">{{ $deckCount * 2 }}</div>
                                <div class="stat-label">kombinasi hasil</div>
                            </div>
                        </div>
                        <div class="col-sm-4">
                            <div class="stat-box rounded-4 p-3 h-100">
                                <div class="stat-number">{{ count($spreads) }}</div>
                                <div class="stat-label">spread utama</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5">
                    <div class="visual-shell mx-auto">
                        <div class="moon-glow"></div>
                        <div class="deck-stack">
                            <img src="{{ asset('assets/tarot/card-back.svg') }}" alt="">
                            <img src="{{ asset('assets/tarot/card-back.svg') }}" alt="">
                            <img src="{{ asset('assets/tarot/card-back.svg') }}" alt="">
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="mb-3">
            <div class="d-flex flex-column flex-lg-row align-items-lg-end justify-content-between gap-3 mb-4">
                <div>
                    <p class="text-uppercase hero-kicker mb-2">Choose Your Spread</p>
                    <h2 class="tarot-section-title mb-0">Mulai dari spread yang paling cocok dengan pertanyaanmu.</h2>
                </div>
            </div>

            <div class="row g-4">
                @foreach ($spreads as $spread)
                    <div class="col-lg-4">
                        <article class="spread-card h-100 rounded-5 p-4">
                            <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                                <span class="badge text-bg-warning px-3 py-2 rounded-pill text-dark">{{ $spread['card_count'] }} kartu</span>
                                <span class="small text-uppercase tracking">{{ $spread['slug'] }}</span>
                            </div>

                            <h3 class="tarot-card-title mb-3">{{ $spread['name'] }}</h3>
                            <p class="tarot-copy">{{ $spread['description'] }}</p>

                            <div class="d-grid gap-2 mb-4">
                                @foreach ($spread['positions'] as $position)
                                    <div class="position-pill rounded-pill px-3 py-2">{{ $position['label'] }}</div>
                                @endforeach
                            </div>

                            <a href="{{ route('reading.show', $spread['slug']) }}" class="btn btn-lg btn-warning rounded-pill fw-bold">
                                Pilih spread ini
                            </a>
                        </article>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="mt-5">
            <div class="d-flex flex-column flex-lg-row align-items-lg-end justify-content-between gap-3 mb-4">
                <div>
                    <p class="text-uppercase hero-kicker mb-2">Deck Gallery</p>
                    <h2 class="tarot-section-title mb-0">Intip beberapa kartu yang sedang menunggu untuk berbicara.</h2>
                </div>
            </div>

            <div class="row g-4">
                @foreach ($featuredCards as $card)
                    <div class="col-6 col-lg-2">
                        <article class="spread-card h-100 rounded-5 p-3 text-center">
                            <img
                                class="img-fluid rounded-4 shadow-sm mb-3"
                                src="{{ asset($card['image_path']) }}"
                                alt="{{ $card['name'] }}"
                                onerror="this.onerror=null;this.src='{{ asset('assets/tarot/fallback-card.svg') }}';"
                            >
                            <h3 class="h4 tarot-card-title mb-1">{{ $card['name'] }}</h3>
                            <p class="small tarot-copy mb-0">{{ $card['arcana'] }}</p>
                        </article>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
@endsection
