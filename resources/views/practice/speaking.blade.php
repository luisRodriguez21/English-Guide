@extends('layouts.app', ['tab' => 'practice', 'back' => route('practice'), 'title' => 'Pronunciación'])

@section('content')
<div class="wrap" x-data="speaking(@js($decks))">
    <div class="stack"><h1>Pronunciación</h1><p class="muted">Escucha la palabra, toca el micrófono y dila en voz alta. La app te dice si te entendió.</p></div>
    @include('practice._deck-select')

    <template x-if="!supported">
        <div class="soon"><span class="tag">Aviso</span><span>Tu navegador no tiene reconocimiento de voz. Ábrela en <b>Chrome</b> (Android o compu) o en <b>Safari</b> (iPhone).</span></div>
    </template>

    <template x-if="card">
        <div class="card stack drill" style="align-items:center;text-align:center">
            <span class="muted" style="font-size:.85rem" x-text="`${i + 1} de ${order.length}` + (streak > 1 ? ` · 🔥 ${streak} seguidas` : '')"></span>
            <span style="font-size:3rem;line-height:1" x-show="card.img" x-text="card.img"></span>
            <b class="say-word" x-text="card.en"></b>
            <span class="muted" x-text="card.es"></span>
            <div class="row" style="justify-content:center;gap:14px">
                <button type="button" class="big-btn ghost" @click="listen()" aria-label="Escuchar cómo se dice">🔊</button>
                <button type="button" class="big-btn mic" :class="listening && 'on'" @click="listening ? stop() : start()" :disabled="!supported" :aria-label="listening ? 'Detener' : 'Hablar'" x-text="listening ? '⏹' : '🎤'"></button>
            </div>
            <span class="muted" style="font-size:.88rem" x-show="listening">Te escucho… di la palabra</span>
            <template x-if="result">
                <div class="feedback" style="width:100%" :class="{ 'fb-ok': result.verdict === 'perfect', 'fb-mid': result.verdict === 'almost', 'fb-no': result.verdict === 'again' || result.verdict === 'silent' }" role="status">
                    <h3 x-text="{ perfect: '¡Perfecto! 🎉', almost: 'Casi', again: 'Intenta de nuevo', silent: 'No te escuché' }[result.verdict]"></h3>
                    <p x-show="result.heard && result.verdict !== 'perfect'">Escuché: <b x-text="`“${result.heard}”`"></b></p>
                    <p class="muted" x-show="result.verdict === 'silent'">Acércate al micrófono y habla un poco más fuerte.</p>
                </div>
            </template>
            <button type="button" class="btn block" @click="next()">Siguiente palabra</button>
        </div>
    </template>
    <p class="muted" style="font-size:.85rem">La app reconoce <b>qué palabra</b> dijiste (con el reconocimiento de voz de tu celular), no califica cada sonido.</p>
</div>
@endsection
