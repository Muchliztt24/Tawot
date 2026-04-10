<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Tawot' }}</title>
    <meta name="description" content="Web tarot fun berbasis Laravel Blade dengan spread, shuffle kartu, dan makna upright/reversed.">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=cormorant-garamond:500,600,700|dm-sans:400,500,700" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset('assets/tarot-ui.css') }}">
</head>
<body class="tarot-body">
    @yield('content')

    <div class="ritual-loader" id="ritualLoader" aria-hidden="true">
        <div class="ritual-loader__inner">
            <div class="candle-scene">
                <div class="candle-glow"></div>
                <div class="candle-flame">
                    <span class="flame flame-core"></span>
                    <span class="flame flame-outer"></span>
                </div>
                <div class="candle-body"></div>
                <div class="candle-shadow"></div>
            </div>
            <p class="ritual-loader__title mb-2">Membaca energi kartu...</p>
            <p class="ritual-loader__text mb-0">Lilin menyala, deck sedang menata pesan yang akan muncul.</p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="{{ asset('assets/tarot-ui.js') }}" defer></script>
</body>
</html>
