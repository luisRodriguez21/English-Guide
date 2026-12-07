<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#FFFFFF">
    <meta name="description" content="Guía de estudio de inglés: gramática, vocabulario, phrasal verbs y quizzes de los 3 libros.">
    <title>{{ isset($title) && $title ? $title.' · ' : '' }}English Guide</title>
    {{-- Aplica tema y tamaño de letra antes de pintar, para que no parpadee. --}}
    <script>
        (function () { try {
            var t = JSON.parse(localStorage.getItem('eg-theme') || 'null'); if (t) document.documentElement.dataset.theme = t;
            if (JSON.parse(localStorage.getItem('eg-big') || 'false')) document.documentElement.classList.add('big');
        } catch (e) {} })();
    </script>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/favicon.ico" sizes="32x32">
    <link rel="icon" href="/icons/icon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="English Guide">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Lexend:wght@400;500;600&family=Outfit:wght@600;700;800&family=JetBrains+Mono:wght@500&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- Libros 1–3 tienen su color en app.css; un libro nuevo toma el de content/libros.json (o el azul principal). --}}
    @php $extraBooks = collect(app(\App\Support\Content::class)->books())->filter(fn ($b, $n) => $n > 3 || $b['color']); @endphp
    @if ($extraBooks->isNotEmpty())
        <style>:root{ @foreach ($extraBooks as $n => $b) --b{{ $n }}: {{ $b['color'] ?? 'var(--accent)' }}; @endforeach }</style>
    @endif
</head>
<body x-data>
<a class="skip" href="#contenido">Saltar al contenido</a>
<div class="app">
    <nav class="rail" aria-label="Principal">
        <a class="brand" href="{{ route('home') }}">English <span>Guide</span></a>
        @include('partials.nav', ['active' => $tab ?? null, 'rail' => true])
        <div class="rail-extra">
            <a class="tab {{ ($tab ?? null) === 'basics' ? 'on' : '' }}" href="{{ route('basics') }}"><span class="ic" style="font-size:1.1rem">🔤</span>Lo básico</a>
            <a class="tab {{ ($tab ?? null) === 'resources' ? 'on' : '' }}" href="{{ route('resources') }}"><span class="ic">@include('partials.icon', ['name' => 'book'])</span>Recursos</a>
            <a class="tab" href="https://dictionary.cambridge.org/dictionary/english-spanish/" target="_blank" rel="noopener"><span class="ic">@include('partials.icon', ['name' => 'external'])</span>Diccionario</a>
        </div>
        <p class="foot">Sin cuenta: tu avance se guarda solo en este dispositivo.</p>
    </nav>
    <div class="main">
        <header class="topbar"><div class="topbar-in">
            @isset($back)
                <a class="back" href="{{ $back }}" aria-label="Volver">@include('partials.icon', ['name' => 'back'])</a>
            @endisset
            <a class="brand" href="{{ route('home') }}">English <span>Guide</span></a>
            <span class="spacer"></span>
            <a class="iconbtn mobile-only" href="{{ route('resources') }}" aria-label="Recursos: diccionario, páginas y videos" title="Recursos">@include('partials.icon', ['name' => 'book', 'size' => 22])</a>
            @include('partials.theme-buttons')
        </div></header>
        <main id="contenido">
            @yield('content')
        </main>
    </div>
    <div class="toast" role="status" x-show="$store.speech.hint" x-cloak x-transition.opacity @click="$store.speech.hint = null"><span x-text="$store.speech.hint"></span></div>
    <nav class="tabbar" aria-label="Principal">
        @include('partials.nav', ['active' => $tab ?? null, 'rail' => false])
    </nav>
</div>
</body>
</html>
