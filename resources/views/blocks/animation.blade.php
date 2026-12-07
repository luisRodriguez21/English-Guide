{{-- Explicación animada paso a paso: { "type": "animation", "title": "...", "steps": [{ "text": "The man ~~who is~~ eating", "note": "..." }] } --}}
@php use App\Support\Inline; $steps = $block['steps']; @endphp
<section class="block" @if ($anchor) id="{{ $anchor }}" @endif
    x-data="{ i: 0, n: {{ count($steps) }}, playing: false, timer: null,
        go(k) { this.i = (k + this.n) % this.n },
        play() { this.playing = !this.playing; clearInterval(this.timer); if (this.playing) { if (this.i === this.n - 1) this.i = 0; this.timer = setInterval(() => { if (this.i < this.n - 1) this.i++; else { this.playing = false; clearInterval(this.timer) } }, 2600) } } }">
    <div class="block-h"><span class="k">Paso a paso</span></div>
    <h2>{{ $block['title'] }}</h2>
    <div class="anim">
        <div class="anim-stage" aria-live="polite">
            @foreach ($steps as $k => $step)
                <div class="anim-frame" x-show="i === {{ $k }}" @if ($k > 0) x-cloak @endif
                     x-transition:enter="anim-enter" x-transition:enter-start="anim-from" x-transition:enter-end="anim-to">
                    <p class="anim-text">{{ Inline::html($step['text']) }}</p>
                    @isset($step['note'])<p class="anim-note">{{ Inline::html($step['note']) }}</p>@endisset
                </div>
            @endforeach
        </div>
        <div class="anim-controls">
            <button type="button" class="iconbtn" @click="go(i - 1)" aria-label="Paso anterior">‹</button>
            <div class="anim-dots">
                @foreach ($steps as $k => $step)<button type="button" :class="i === {{ $k }} && 'on'" @click="i = {{ $k }}" aria-label="Paso {{ $k + 1 }}"></button>@endforeach
            </div>
            <button type="button" class="iconbtn" @click="go(i + 1)" aria-label="Paso siguiente">›</button>
            <button type="button" class="chip" @click="play()" x-text="playing ? '⏸ Pausa' : '▶ Reproducir'">▶ Reproducir</button>
        </div>
    </div>
</section>
