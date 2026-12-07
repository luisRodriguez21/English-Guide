@extends('layouts.app', ['tab' => 'home', 'back' => route('book', $book['n']), 'title' => $section['id'].' · '.$title])

@section('content')
@php
    use App\Support\Content;
    $n = $book['n'];
    $url = Content::sectionUrl($n, $section['id']);
    $jumpLabels = ['phrasal_verbs' => 'Expresiones', 'vocabulary' => 'Vocabulario', 'grammar' => 'Gramática', 'animation' => 'Paso a paso', 'videos' => 'Video', 'quiz' => 'Quiz', 'speaking' => 'Speaking', 'links' => 'Más práctica'];
    $jumps = $rich ? collect($rich['blocks'])->pluck('type')->unique()->map(fn ($t) => [$t, $jumpLabels[$t] ?? $t])->values() : collect();
@endphp
<div class="wrap" x-data x-init="$store.progress.visit({{ $n }}, @js($section['id']), @js($title), @js($url))">
    <div class="sec-hero">
        <nav class="crumbs" aria-label="Ruta"><a href="{{ route('book', $n) }}">{{ $book['title'] }}</a><span>›</span><span>Lección {{ $lesson['number'] }}</span></nav>
        <div class="row" style="gap:14px;align-items:flex-start">
            <span class="continue" style="padding:0;background:none;border:0;box-shadow:none"><span class="num" style="width:58px;height:58px;font-size:1.5rem">{{ $section['id'] }}</span></span>
            <div style="min-width:0"><h1>{{ $title }}</h1></div>
        </div>
    </div>

    @if ($jumps->isNotEmpty())
        <div class="jump"><div class="chips">
            @foreach ($jumps as [$type, $label])
                <a class="chip" href="#b-{{ $type }}">{{ $label }}</a>
            @endforeach
        </div></div>
    @endif

    @if ($section['speaking'])
        <section class="block card">
            <div class="block-h"><span class="k">Al terminar podrás</span></div>
            <ul class="objectives">
                @foreach ($section['speaking'] as $goal)<li>{{ $goal }}</li>@endforeach
            </ul>
        </section>
    @endif

    @if ($rich)
        @php $seenTypes = []; @endphp
        @foreach ($rich['blocks'] as $block)
            @php $anchor = in_array($block['type'], $seenTypes) ? null : 'b-'.$block['type']; $seenTypes[] = $block['type']; @endphp
            @includeIf('blocks.'.$block['type'], ['block' => $block, 'anchor' => $anchor, 'quizzes' => $quizzes])
        @endforeach
    @else
        <section class="block">
            <div class="block-h"><span class="k">Gramática</span></div><h2>Temas de gramática</h2>
            <div class="stack">
                @foreach ($section['grammar'] as $g)<div class="topic"><span class="tag">Tema</span><span>{{ $g }}</span></div>@endforeach
            </div>
        </section>
        <section class="block">
            <div class="block-h"><span class="k">Vocabulario</span></div><h2>Vocabulario</h2>
            <div class="words">
                @foreach (collect($section['vocabulary'])->flatMap(fn ($v) => preg_split('/;\s*/', $v)) as $w)<span class="word">{{ $w }}</span>@endforeach
            </div>
        </section>
        <div class="soon"><span class="tag">Pronto</span><span>Las explicaciones, ejemplos y el quiz de esta sección se agregan a medida que se ve en clase. Mira cómo quedará en <a href="{{ Content::sectionUrl(3, '8A') }}">Libro 3 · 8A</a>.</span></div>
    @endif

    @php $deckId = $n.'-'.strtolower($section['id']); $deckIds = collect(app(Content::class)->wordDecks())->pluck('id')->all(); @endphp
    @if (in_array($deckId, $deckIds))
        <section class="block">
            <div class="block-h"><span class="k">Practica estas palabras</span></div>
            <div class="modes">
                <a class="mode" href="{{ route('practice.listening', ['mazo' => $deckId]) }}"><span class="pic" aria-hidden="true">🎧</span><b>Escucha</b><span class="muted">Oye y elige</span></a>
                <a class="mode" href="{{ route('practice.speaking', ['mazo' => $deckId]) }}"><span class="pic" aria-hidden="true">🎤</span><b>Pronunciación</b><span class="muted">Dila en voz alta</span></a>
            </div>
        </section>
    @endif
    @if ($section['needs_review'])
        <p class="review-flag"><span class="tag">Nota</span><span>Esta parte del temario tiene una posible errata del libro; la estamos revisando.</span></p>
    @endif

    <div class="grid2">
        @if ($other)
            <a class="list-link" href="{{ Content::sectionUrl($n, $other['id']) }}">
                <span class="t"><span class="muted" style="font-size:.82rem">Sección {{ $other['letter'] }} de esta lección</span><b>{{ $other['id'] }} · {{ $otherTitle }}</b></span>
                <span class="chev">@include('partials.icon', ['name' => 'chev', 'size' => 20])</span>
            </a>
        @endif
        <a class="list-link" href="{{ route('book', $n) }}">
            <span class="t"><span class="muted" style="font-size:.82rem">Volver al índice</span><b>Todas las lecciones del {{ $book['title'] }}</b></span>
            <span class="chev">@include('partials.icon', ['name' => 'chev', 'size' => 20])</span>
        </a>
    </div>
    <p class="ref">Corresponde a {{ $book['title'] }}, lección {{ $lesson['number'] }}, sección {{ $section['letter'] }}. Explicaciones y ejemplos propios: no reproducen el libro.</p>
</div>
@endsection
