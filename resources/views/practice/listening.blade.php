@extends('layouts.app', ['tab' => 'practice', 'back' => route('practice'), 'title' => 'Quiz de escucha'])

@section('content')
<div class="wrap" x-data="listening(@js($decks))">
    <div class="stack"><h1>Quiz de escucha</h1><p class="muted">Escucha y elige la palabra que oíste.</p></div>
    @include('practice._deck-select')

    <template x-if="!done && card">
        <div class="card stack drill">
            <div class="qtop"><span class="bar" style="--bc:var(--ok)"><i :style="`width:${(i + (picked ? 1 : 0)) / round.length * 100}%`"></i></span><b x-text="`${i + 1}/${round.length}`"></b></div>
            <div class="row" style="justify-content:center;gap:12px">
                <button type="button" class="big-btn" @click="play()" aria-label="Escuchar">🔊</button>
                <button type="button" class="chip" @click="play(true)">🐢 Más lento</button>
            </div>
            <div class="opts">
                <template x-for="(o, k) in options" :key="i + '-' + k">
                    <button type="button" class="opt" :disabled="!!picked" @click="choose(o)" :class="picked && (o.en === card.en ? 'right' : (picked === o ? 'wrong' : ''))">
                        <span class="row" style="gap:12px"><span class="k" x-text="String.fromCharCode(65 + k)"></span><span x-text="o.en"></span></span>
                    </button>
                </template>
            </div>
            <template x-if="picked">
                <div class="feedback" :class="picked.en === card.en ? 'fb-ok' : 'fb-no'" role="status">
                    <h3 x-text="picked.en === card.en ? '¡Correcto!' : 'Era otra:'"></h3>
                    <p class="row" style="gap:10px"><span style="font-size:1.8rem" x-show="card.img" x-text="card.img"></span><span><b x-text="card.en"></b> · <span x-text="card.es"></span></span></p>
                    <button type="button" class="btn block" @click="next()" x-text="i + 1 < round.length ? 'Siguiente' : 'Ver resultado'"></button>
                </div>
            </template>
        </div>
    </template>
    <template x-if="done">
        <div class="card stack" style="align-items:center;text-align:center">
            <span class="score"><span x-text="right"></span><span class="muted" style="font-size:.45em" x-text="'/' + round.length"></span></span>
            <h2 x-text="right === round.length ? '¡Oído perfecto!' : 'Bien. Repite para afinar el oído.'"></h2>
            <button type="button" class="btn" @click="newRound()">Otra ronda</button>
        </div>
    </template>
</div>
@endsection
