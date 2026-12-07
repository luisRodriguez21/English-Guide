@extends('layouts.app', ['tab' => 'review', 'title' => 'Mi repaso'])

@section('content')
<div class="wrap">
    <div class="stack"><h1>Mi repaso</h1><p class="muted">Tarjetas para memorizar y los errores de tus quizzes. Todo se guarda solo en este dispositivo.</p></div>

    <section class="stack" x-data="flashcards(@js($decks))">
        <div class="section-h">
            <h2>Tarjetas</h2>
        </div>
        <label class="select">
            <span class="muted" style="font-size:.85rem">Mazo</span>
            <select x-model="deck" @change="reset()">
                @foreach (collect($decks)->groupBy('book')->sortKeys() as $bookN => $group)
                    <optgroup label="Libro {{ $bookN }}">
                        @foreach ($group as $d)<option value="{{ $d['id'] }}">{{ $d['label'] }} ({{ count($d['cards']) }})</option>@endforeach
                    </optgroup>
                @endforeach
            </select>
        </label>
        <template x-if="card">
            <div class="stack">
                <div class="fc" :class="flip && 'flip'" role="button" tabindex="0" aria-label="Voltear tarjeta" @click="flip = !flip" @keydown.enter.prevent="flip = !flip" @keydown.space.prevent="flip = !flip">
                    <div class="fc-in">
                        <div class="fc-face">
                            <span class="eyebrow" x-text="`${current.kind} · quedan ${queue.length} de ${current.cards.length}`"></span>
                            <span class="w" x-text="card.front"></span>
                            <span class="muted">¿Qué significa? Toca para voltear</span>
                        </div>
                        <div class="fc-face fc-back">
                            <span class="pic" x-show="card.img" x-text="card.img" style="font-size:3rem;line-height:1"></span>
                            <span class="w" style="font-size:1.6rem" x-text="card.es"></span>
                            <span class="muted" x-show="card.meaning"><i x-text="card.meaning"></i></span>
                            <span style="font-family:var(--mono);font-size:.85rem" x-show="card.forms" x-text="card.forms"></span>
                            <span x-show="card.example" x-text="card.example"></span>
                        </div>
                    </div>
                </div>
                <div class="grid2" style="grid-template-columns:1fr 1fr">
                    <button type="button" class="btn ghost" @click="again()">Otra vez</button>
                    <button type="button" class="btn" @click="know()">Me la sé</button>
                </div>
            </div>
        </template>
        <template x-if="!card && current">
            <div class="card fc-done">
                <h3>Terminaste este mazo</h3>
                <p class="muted" x-text="`Te sabes las ${known} tarjetas de ${current.label}.`"></p>
                <button type="button" class="btn" @click="reset()">Repasar otra vez</button>
            </div>
        </template>
    </section>

    <section class="stack" x-data="mistakes()">
        <div class="section-h"><h2>Errores para repasar</h2><a class="btn" style="min-height:40px;padding:0 14px" href="{{ route('practice.errors') }}" x-show="list.some(e => e.item)">🎯 Repasarlos</a></div>
        <template x-for="(e, k) in list.slice(0, 10)" :key="k">
            <div class="topic" style="flex-direction:column;gap:6px">
                <span class="muted" style="font-size:.82rem" x-text="e.where"></span>
                <b x-text="e.q"></b>
                <span>Respuesta: <mark x-text="e.ans"></mark></span>
                <span class="muted" x-html="e.why"></span>
                <a :href="`{{ url('/quiz') }}/${e.quiz}`" style="font-size:.9rem">Volver a hacer este quiz</a>
            </div>
        </template>
        <button type="button" class="btn ghost" x-show="list.length" x-cloak @click="clear()">Borrar mis errores</button>
        <div class="empty card" x-show="!list.length">
            <b style="color:var(--ink)">Aún no tienes errores guardados</b>
            <span>Cuando falles una pregunta en un quiz, aparece aquí con su explicación.</span>
            <a class="btn" href="{{ route('quiz', $firstQuiz) }}">Hacer un quiz</a>
        </div>
    </section>
</div>
@endsection
