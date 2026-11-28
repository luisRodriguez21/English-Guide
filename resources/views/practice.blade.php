@extends('layouts.app', ['tab' => 'practice', 'title' => 'Practicar'])

@section('content')
<div class="wrap" x-data>
    <div class="stack"><h1>Practicar</h1><p class="muted">Un quiz por tema. Cada respuesta te dice al momento si está bien y por qué.</p></div>
    <section class="stack">
        <h2>Disponibles</h2>
        @foreach ($quizzes as $q)
            <a class="list-link" href="{{ route('quiz', $q['id']) }}">
                <span class="dot" style="background:var(--b{{ $q['book'] }});width:12px;height:12px"></span>
                <span class="t"><b>{{ $q['title'] }}</b>
                    <span class="muted" style="font-size:.88rem">{{ $q['where'] }} · {{ count($q['questions']) }} preguntas<span x-show="$store.progress.best[@js($q['id'])] != null" x-cloak> · tu mejor: <span x-text="$store.progress.best[@js($q['id'])]"></span>/{{ count($q['questions']) }}</span></span>
                </span>
                <span class="chev">@include('partials.icon', ['name' => 'chev', 'size' => 20])</span>
            </a>
        @endforeach
    </section>
    <section class="stack">
        <h2>Próximos quizzes</h2>
        @foreach ($soon as $s)
            <div class="list-link" style="opacity:.6"><span class="tag">Pronto</span><span class="t"><b>{{ $s['title'] }}</b><span class="muted" style="font-size:.88rem">Libro {{ $s['n'] }} · {{ $s['id'] }}</span></span></div>
        @endforeach
        <div class="checkpoint"><span class="tag">Checkpoint</span><span><b>Quiz mixto de las lecciones 1 a 7</b><br><span style="font-size:.88rem">Llega cuando esas lecciones tengan su contenido.</span></span></div>
    </section>
</div>
@endsection
