@extends('layouts.app', ['tab' => 'practice', 'title' => 'Practicar'])

@section('content')
<div class="wrap" x-data>
    <div class="stack"><h1>Practicar</h1><p class="muted">Un quiz por tema. Cada respuesta te dice al momento si está bien y por qué.</p></div>
    @foreach (collect($quizzes)->groupBy('book')->sortKeys() as $bookN => $group)
        <section class="stack">
            <div class="section-h"><h2>Libro {{ $bookN }}</h2><span class="muted" style="font-size:.88rem">{{ $group->count() }} quizzes</span></div>
            @foreach ($group->sortBy(fn ($q) => $q['kind'] === 'topic' ? 1 : 0) as $q)
                <a class="list-link" href="{{ route('quiz', $q['id']) }}">
                    @if ($q['kind'] === 'topic')
                        <span class="dot" style="background:var(--b{{ $q['book'] }});width:12px;height:12px"></span>
                    @else
                        <span class="tag" style="background:var(--accent);color:var(--accent-ink)">{{ $q['kind'] === 'checkpoint' ? 'Checkpoint' : 'Mixto' }}</span>
                    @endif
                    <span class="t"><b>{{ $q['title'] }}</b>
                        <span class="muted" style="font-size:.88rem">{{ $q['where'] }} · {{ count($q['questions']) }} preguntas<span x-show="$store.progress.best[@js($q['id'])] != null" x-cloak> · tu mejor: <span x-text="$store.progress.best[@js($q['id'])]"></span>/{{ count($q['questions']) }}</span></span>
                    </span>
                    <span class="chev">@include('partials.icon', ['name' => 'chev', 'size' => 20])</span>
                </a>
            @endforeach
        </section>
    @endforeach
    <section class="stack">
        <h2>Próximos quizzes del Libro 3</h2>
        @foreach ($soon as $s)
            <div class="list-link" style="opacity:.6"><span class="tag">Pronto</span><span class="t"><b>{{ $s['title'] }}</b><span class="muted" style="font-size:.88rem">Libro {{ $s['n'] }} · {{ $s['id'] }}</span></span></div>
        @endforeach
        <div class="checkpoint"><span class="tag">Checkpoint</span><span><b>Quiz mixto de las lecciones 1 a 7</b><br><span style="font-size:.88rem">Llega cuando esas lecciones tengan su contenido.</span></span></div>
    </section>
</div>
@endsection
