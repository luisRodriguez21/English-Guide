@extends('layouts.app', ['tab' => 'practice', 'title' => 'Practicar'])

@section('content')
@php $byBook = collect($quizzes)->groupBy('book')->sortKeys(); @endphp
<div class="wrap" x-data="{ book: String(egStore.get('practice-book', $store.progress.last?.n || {{ $byBook->keys()->first() }})) }" x-init="$watch('book', v => egStore.set('practice-book', v))">
    <div class="stack"><h1>Practicar</h1><p class="muted">Un quiz por tema. Cada respuesta te dice al momento si está bien y por qué.</p></div>
    <div class="jump practice-tabs"><div class="chips" role="tablist" aria-label="Elegir libro">
        @foreach ($byBook as $bookN => $group)
            <button type="button" role="tab" class="chip" :class="book === '{{ $bookN }}' && 'on'" :aria-selected="(book === '{{ $bookN }}').toString()" @click="book = '{{ $bookN }}'; window.scrollTo({ top: 0 })">
                <span class="dot" style="background:var(--b{{ $bookN }})"></span>Libro {{ $bookN }} <span class="count">{{ $group->count() }}</span>
            </button>
        @endforeach
    </div></div>
    @foreach ($byBook as $bookN => $group)
        <section class="stack" x-show="book === '{{ $bookN }}'" @if (! $loop->first) x-cloak @endif>
            <div class="section-h"><h2>Libro {{ $bookN }}</h2><span class="muted" style="font-size:.88rem">{{ $group->count() }} quizzes</span></div>
            @foreach ($group->sortBy(fn ($q) => $q['kind'] === 'topic' ? 1 : 0) as $q)
                <a class="list-link quiz-row" href="{{ route('quiz', $q['id']) }}">
                    @if ($q['kind'] === 'topic')
                        <span class="sid" style="--bc:var(--b{{ $q['book'] }})">{{ $q['section'] }}</span>
                    @else
                        <span class="tag" style="background:var(--accent);color:var(--accent-ink)">{{ $q['kind'] === 'checkpoint' ? 'Checkpoint' : 'Mixto' }}</span>
                    @endif
                    <span class="t"><b>{{ $q['title'] }}</b>
                        <span class="muted" style="font-size:.84rem">@if ($q['kind'] !== 'topic'){{ $q['where'] }} · @endif{{ count($q['questions']) }} preguntas<span x-show="$store.progress.best[@js($q['id'])] != null" x-cloak> · tu mejor: <span x-text="$store.progress.best[@js($q['id'])]"></span>/{{ count($q['questions']) }}</span></span>
                    </span>
                    <span class="chev">@include('partials.icon', ['name' => 'chev', 'size' => 20])</span>
                </a>
            @endforeach
        </section>
    @endforeach
    @if ($soon)
    <section class="stack">
        <h2>Próximos quizzes</h2>
        @foreach ($soon as $s)
            <div class="list-link" style="opacity:.6"><span class="tag">Pronto</span><span class="t"><b>{{ $s['title'] }}</b><span class="muted" style="font-size:.88rem">Libro {{ $s['n'] }} · {{ $s['id'] }}</span></span></div>
        @endforeach
    </section>
    @endif
</div>
@endsection
