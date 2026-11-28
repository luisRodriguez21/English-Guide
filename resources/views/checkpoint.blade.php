@extends('layouts.app', ['tab' => 'home', 'back' => route('book', $book['n']), 'title' => 'Checkpoint '.$book['title']])

@section('content')
@php use App\Support\Content; $n = $book['n']; @endphp
<div class="wrap">
    <div class="stack">
        <nav class="crumbs" aria-label="Ruta"><a href="{{ route('book', $n) }}">{{ $book['title'] }}</a><span>›</span><span>Checkpoint</span></nav>
        <h1>Checkpoint: lecciones 1 a {{ $after }}</h1>
        <p class="muted">Un repaso de la primera mitad del libro antes de seguir. Haz el quiz mixto; si fallas algo, abajo tienes el enlace a la sección donde se explica.</p>
    </div>

    @if ($quiz)
        <a class="cta-quiz" href="{{ route('quiz', $quiz['id']) }}">
            <span class="t">
                <span class="eyebrow" style="color:inherit;opacity:.8">Quiz mixto</span>
                <h3>{{ $quiz['title'] }}</h3>
                <span style="opacity:.85">{{ count($quiz['questions']) }} preguntas de las lecciones 1 a {{ $after }}</span>
            </span>
            @include('partials.icon', ['name' => 'play', 'size' => 26])
        </a>
    @else
        <div class="soon"><span class="tag">Pronto</span><span>El quiz mixto llega cuando las lecciones 1 a {{ $after }} tengan su contenido.</span></div>
    @endif

    <section class="stack">
        <h2>Qué entra</h2>
        @foreach ($lessons as $lesson)
            <div class="lesson">
                <div class="lesson-h"><span class="n">{{ $lesson['number'] }}</span><h3>Lección {{ $lesson['number'] }}</h3></div>
                <div class="secs">
                    @foreach ($lesson['sections'] as $s)
                        <a class="sec" href="{{ Content::sectionUrl($n, $s['id']) }}"><b>{{ $s['id'] }} · {{ $content->sectionTitle($s, $content->rich($n, $s['id'])) }}</b><span class="g">{{ implode(' · ', $s['grammar']) }}</span></a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </section>
</div>
@endsection
