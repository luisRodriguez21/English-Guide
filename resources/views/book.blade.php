@extends('layouts.app', ['tab' => 'home', 'back' => route('home'), 'title' => $book['title']])

@section('content')
@php $n = $book['n']; @endphp
<div class="wrap" x-data>
    <div class="stack">
        <p class="eyebrow" style="color:var(--b{{ $n }})">{{ $book['title'] }} · {{ $book['level'] }}</p>
        <h1>Lecciones del {{ $book['title'] }}</h1>
        <p class="muted">{{ $book['summary'] }}</p>
    </div>
    <div class="chips">
        @foreach ($books as $x => $b)
            <a class="chip {{ $x === $n ? 'on' : '' }}" href="{{ route('book', $x) }}">{{ $b['title'] }}</a>
        @endforeach
    </div>
    <div class="lessons">
        @foreach ($book['lessons'] as $lesson)
            @if ($lesson['checkpoint'])
                @php $cpQuiz = $content->quiz('checkpoint-'.$n); @endphp
                <a class="checkpoint" href="{{ route('checkpoint', $n) }}" @if ($cpQuiz) style="border-style:solid;border-color:var(--accent)" @endif>
                    <span class="tag" @if ($cpQuiz) style="background:var(--accent);color:var(--accent-ink)" @endif>Checkpoint</span>
                    <span style="flex:1"><b>Repaso de las lecciones 1 a {{ $lesson['after'] }}</b><br><span style="font-size:.88rem">{{ $cpQuiz ? 'Quiz mixto de '.count($cpQuiz['questions']).' preguntas' : 'Quiz mixto con la gramática de la primera mitad · pronto' }}</span></span>
                    <span class="chev">@include('partials.icon', ['name' => 'chev', 'size' => 20])</span>
                </a>
                @continue
            @endif
            @php
                $ready = collect($lesson['sections'])->contains(fn ($s) => $content->rich($n, $s['id']));
                $keys = collect($lesson['sections'])->map(fn ($s) => $n.'-'.$s['id'])->values();
            @endphp
            <article class="lesson2" style="--bc:var(--b{{ $n }})">
                <header class="lesson2-h">
                    <span class="n">{{ $lesson['number'] }}</span>
                    <div class="t">
                        <h2>Lección {{ $lesson['number'] }}</h2>
                        <span class="muted"><span x-text="{{ $keys->toJson() }}.filter(k => $store.progress.seen(k)).length">0</span> de {{ count($lesson['sections']) }} secciones vistas</span>
                    </div>
                    @unless ($ready)<span class="tag">Pronto</span>@endunless
                </header>
                <div class="lesson2-secs">
                    @foreach ($lesson['sections'] as $s)
                        @php $rs = $content->rich($n, $s['id']); @endphp
                        <a class="sec2" href="{{ \App\Support\Content::sectionUrl($n, $s['id']) }}">
                            <span class="sec2-top">
                                <span class="letter">{{ $s['letter'] }}</span>
                                <span class="muted" style="font-size:.82rem;font-weight:700">Sección {{ $s['id'] }}</span>
                                <span class="seen" x-show="$store.progress.seen('{{ $n }}-{{ $s['id'] }}')" x-cloak>✓ Vista</span>
                            </span>
                            <b class="st">{{ $rs['title'] ?? $content->sectionTitle($s) }}</b>
                            <span class="g">{{ implode(' · ', $s['grammar']) }}</span>
                        </a>
                    @endforeach
                </div>
            </article>
        @endforeach
    </div>
</div>
@endsection
