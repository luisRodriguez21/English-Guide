@extends('layouts.app', ['tab' => 'practice', 'back' => route('practice'), 'title' => 'Dictado'])

@section('content')
<div class="wrap" x-data="dictation(@js($sentences), @js(array_keys($books)))">
    <div class="stack"><h1>Dictado</h1><p class="muted">Escucha la frase y escríbela. Puedes oírla las veces que quieras.</p></div>
    <div class="practice-tabs"><div class="chips" role="tablist">
        @foreach ($books as $n => $b)
            <button type="button" role="tab" class="chip" :class="book === '{{ $n }}' && 'on'" @click="book = '{{ $n }}'"><span class="dot" style="background:var(--b{{ $n }})"></span>{{ $b['title'] }}</button>
        @endforeach
    </div></div>

    <template x-if="!done && s">
        <div class="card stack drill">
            <div class="qtop"><span class="bar" style="--bc:var(--ok)"><i :style="`width:${(i + (result ? 1 : 0)) / round.length * 100}%`"></i></span><b x-text="`${i + 1}/${round.length}`"></b></div>
            <div class="row" style="justify-content:center;gap:12px">
                <button type="button" class="big-btn" @click="play()" aria-label="Escuchar la frase">🔊</button>
                <button type="button" class="chip" @click="play(true)">🐢 Más lento</button>
            </div>
            <form class="stack" style="gap:10px" @submit.prevent="result ? next() : check()">
                <input x-ref="input" class="answer" type="text" x-model="typed" :disabled="!!result" placeholder="Escribe lo que escuchas" autocomplete="off" autocapitalize="sentences" spellcheck="false" aria-label="Tu respuesta">
                <button type="submit" class="btn block" x-show="!result" :disabled="!typed.trim()">Comprobar</button>
            </form>
            <template x-if="result">
                <div class="feedback" :class="{ 'fb-ok': result.verdict === 'perfect', 'fb-mid': result.verdict === 'almost', 'fb-no': result.verdict === 'again' }" role="status">
                    <h3 x-text="{ perfect: '¡Perfecto! 🎉', almost: 'Casi. Revisa lo marcado:', again: 'Intenta de nuevo. La frase era:' }[result.verdict]"></h3>
                    <p class="diff"><template x-for="(m, k) in result.marks" :key="k"><span :class="m.ok ? '' : 'miss'" x-text="m.w + ' '"></span></template></p>
                    <p><b x-text="s.text"></b></p>
                    <p class="muted" x-show="s.es" x-text="s.es"></p>
                    <a class="muted" style="font-size:.85rem" :href="s.href" x-text="`Viene de ${s.where}`"></a>
                    <button type="button" class="btn block" @click="next()" x-text="i + 1 < round.length ? 'Siguiente' : 'Ver resultado'"></button>
                </div>
            </template>
        </div>
    </template>
    <template x-if="done">
        <div class="card stack" style="align-items:center;text-align:center">
            <span class="score"><span x-text="right"></span><span class="muted" style="font-size:.45em" x-text="'/' + round.length"></span></span>
            <h2 x-text="right === round.length ? '¡Oído perfecto!' : 'Bien. Cada dictado entrena el oído.'"></h2>
            <button type="button" class="btn" @click="newRound()">Otras 8 frases</button>
        </div>
    </template>
</div>
@endsection
