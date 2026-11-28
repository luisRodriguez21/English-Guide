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
    <div class="stack">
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
            @php $ready = collect($lesson['sections'])->contains(fn ($s) => $content->rich($n, $s['id'])); @endphp
            <article class="lesson {{ $ready ? 'ready' : '' }}">
                <div class="lesson-h">
                    <span class="n">{{ $lesson['number'] }}</span>
                    <div style="flex:1;min-width:0"><h3>Lección {{ $lesson['number'] }}</h3>@unless ($ready)<span class="muted" style="font-size:.88rem">{{ $content->sectionTitle($lesson['sections'][0]) }}</span>@endunless</div>
                    @if ($ready)<span class="tag" style="background:var(--ok-soft);color:var(--ok)">Con práctica</span>@endif
                </div>
                <div class="secs">
                    @foreach ($lesson['sections'] as $s)
                        <a class="sec" href="{{ \App\Support\Content::sectionUrl($n, $s['id']) }}">
                            <span class="row" style="gap:8px"><b>{{ $s['id'] }}</b><span class="tag" style="padding:2px 6px" x-show="$store.progress.seen('{{ $n }}-{{ $s['id'] }}')" x-cloak>Visto</span></span>
                            @php $rs = $content->rich($n, $s['id']); @endphp
                            @if ($rs)<span class="st">{{ $rs['title'] }}</span>@endif
                            <span class="g">{{ implode(' · ', $s['grammar']) }}</span>
                        </a>
                    @endforeach
                </div>
            </article>
        @endforeach
    </div>
</div>
@endsection
