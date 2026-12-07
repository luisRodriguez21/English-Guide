@extends('layouts.app', ['tab' => 'home'])

@section('content')
<div class="wrap" x-data>
    <section class="hero">
        <svg class="doodles" viewBox="0 0 400 260" preserveAspectRatio="xMidYMid slice" aria-hidden="true" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><text x="300" y="40" fill="#fff" stroke="none" font-family="Outfit,sans-serif" font-size="22" font-weight="700">aBC</text><text x="20" y="235" fill="#fff" stroke="none" font-family="Outfit,sans-serif" font-size="20" font-weight="700">123</text><path d="M350 90l4 9 10 1-7 7 2 10-9-5-9 5 2-10-7-7 10-1z"/><path d="M40 30l3 6 7 1-5 5 1 7-6-3-6 3 1-7-5-5 7-1z"/><path d="M372 200v-22l14-4v22"/><circle cx="368" cy="200" r="4"/><circle cx="382" cy="196" r="4"/><path d="M250 240c20-30 60-30 80-10" stroke-dasharray="4 7"/><path d="M180 18c30 10 60 0 90 12" stroke-dasharray="4 7"/><path d="M330 140l20-6-4 20z"/><path d="M12 120h12M18 114v12"/><path d="M386 60h10"/></svg>
        <div class="stack" style="gap:6px"><p class="eyebrow">English Guide</p><h1>¿Qué quieres repasar hoy?</h1></div>
        <form class="search" role="search" action="{{ route('search') }}" method="get">
            @include('partials.icon', ['name' => 'search', 'size' => 22])
            <input name="q" type="search" placeholder="Busca: “noun clauses”, “pasado”…" aria-label="Buscar en los 3 libros">
        </form>
        <div class="chips" aria-label="Búsquedas rápidas">
            @foreach (['phrasal verbs', 'condicionales', 'pasiva', 'preguntas indirectas', 'used to'] as $t)
                <a class="chip" href="{{ route('search', ['q' => $t]) }}">{{ $t }}</a>
            @endforeach
        </div>
    </section>

    @php $startUrl = \App\Support\Content::sectionUrl($start['n'], $start['id']); @endphp
    <a class="continue" href="{{ $startUrl }}" :href="$store.progress.last?.url || @js($startUrl)">
        <span class="num" x-text="$store.progress.last?.id || '{{ $start['id'] }}'">{{ $start['id'] }}</span>
        <span class="t">
            <span class="eyebrow"><span x-text="$store.progress.last ? 'Sigue donde te quedaste' : 'Para empezar'">Para empezar</span> · Libro <span x-text="$store.progress.last?.n || {{ $start['n'] }}">{{ $start['n'] }}</span></span>
            <h3 style="font-size:1.2rem;margin-top:4px" x-text="$store.progress.last?.title || @js($start['title'])">{{ $start['title'] }}</h3>
        </span>
        @include('partials.icon', ['name' => 'chev', 'size' => 20])
    </a>

    <div class="install-card" x-show="$store.app.showInstall" x-cloak>
        <img src="/icons/icon-192.png" alt="" width="52" height="52">
        <div class="t">
            <b>Instala English Guide</b>
            <span class="muted" x-show="$store.app.canPrompt">Tenla como app en tu celular, con su ícono y sin internet.</span>
            <span class="muted" x-show="!$store.app.canPrompt && $store.app.ios">En Safari toca <b>Compartir</b> <span aria-hidden="true">⬆️</span> y luego <b>“Agregar a inicio”</b>.</span>
        </div>
        <button type="button" class="btn" x-show="$store.app.canPrompt" @click="$store.app.install()">Instalar</button>
        <button type="button" class="close" @click="$store.app.dismiss()" aria-label="Ocultar">✕</button>
    </div>

    <section class="stack">
        <div class="section-h"><h2>Tus libros</h2><span class="muted" style="font-size:.88rem">{{ count($books) }} libros</span></div>
        <div class="books compact">
            @foreach ($books as $n => $b)
                <a class="book" href="{{ route('book', $n) }}" style="--bc:var(--b{{ $n }})">
                    <span class="spine"></span>
                    <span class="big">{{ $n }}</span>
                    <b>{{ $b['title'] }} · {{ $b['level'] }}</b>
                    <span class="muted" style="font-size:.88rem">{{ $b['summary'] }}</span>
                    <span class="bar"><i :style="`width:${Math.max(2, $store.progress.countFor({{ $n }}) / {{ $b['sectionCount'] }} * 100)}%`" style="width:2%"></i></span>
                    <span class="muted" style="font-size:.8rem"><span x-text="$store.progress.countFor({{ $n }})">0</span> de {{ $b['sectionCount'] }} secciones vistas</span>
                </a>
            @endforeach
        </div>
    </section>

    <section class="stack">
        <div class="section-h"><h2>Consulta rápida</h2><a class="muted" style="font-size:.88rem" href="{{ route('basics') }}">Ver todo</a></div>
        <div class="quick-grid">
            @foreach (['vocabulario' => ['Lo básico', 'Números, abecedario, colores, el cuerpo…'], 'gramatica' => ['Gramática rápida', 'Cada tiempo y tema en pocas líneas']] as $group => [$label, $desc])
                @php $items = collect($basics)->where('group', $group); @endphp
                <a class="quick-card" href="{{ route('basics') }}#{{ $group }}">
                    <span class="icons" aria-hidden="true">{{ $items->take(5)->pluck('icon')->implode(' ') }}</span>
                    <b>{{ $label }}</b>
                    <span class="muted">{{ $desc }} · {{ $items->count() }} temas</span>
                </a>
            @endforeach
        </div>
    </section>

    <section class="stack">
        <h2>Practica en 2 minutos</h2>
        <div class="grid2">
            @foreach ($quizzes as $q)
                <a class="list-link" href="{{ route('quiz', $q['id']) }}">
                    <span class="tag" style="background:var(--accent-soft);color:var(--accent)">Quiz</span>
                    <span class="t"><b>{{ $q['title'] }}</b><span class="muted" style="font-size:.88rem">{{ count($q['questions']) }} preguntas · {{ $q['where'] }}</span></span>
                    <span class="chev">@include('partials.icon', ['name' => 'chev', 'size' => 20])</span>
                </a>
            @endforeach
            @if ($decks)
                <a class="list-link" href="{{ route('review') }}">
                    <span class="tag" style="background:var(--mark);color:var(--mark-ink)">Tarjetas</span>
                    <span class="t"><b>{{ $decks[0]['label'] }}</b><span class="muted" style="font-size:.88rem">{{ count($decks[0]['cards']) }} tarjetas para voltear</span></span>
                    <span class="chev">@include('partials.icon', ['name' => 'chev', 'size' => 20])</span>
                </a>
            @endif
        </div>
    </section>
</div>
@endsection
