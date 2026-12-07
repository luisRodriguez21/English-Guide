{{-- Reproductor de quiz. Necesita un x-data="quiz(...)" alrededor y las variables back, afterUrl y afterLabel. --}}
@php $fnNames = \App\Support\Inline::FUNCTIONS; @endphp
    {{-- Resultado final --}}
    <template x-if="done">
        <div class="quiz">
            <div class="card stack" style="align-items:center;text-align:center;padding:28px 18px">
                <p class="eyebrow" x-text="quiz.title"></p>
                <span class="score"><span x-text="right"></span><span class="muted" style="font-size:.45em" x-text="'/' + total"></span></span>
                <h2 x-text="verdict"></h2>
                <p class="muted" x-show="quiz.review" x-text="`Te quedan ${remaining()} errores por repasar.`"></p>
            </div>
            <template x-if="misses.length">
                <section class="stack">
                    <h2>Para repasar</h2>
                    <template x-for="(m, k) in misses" :key="k">
                        <div class="topic" style="flex-direction:column;gap:6px"><b x-text="m.q"></b><span>Respuesta: <mark x-text="m.ans"></mark></span><span class="muted" x-html="m.why"></span></div>
                    </template>
                    <p class="muted" style="font-size:.9rem" x-text="quiz.review ? 'Siguen en tu lista: vuelve a intentarlos en otra ronda.' : ''"></p>
                    <p class="muted" style="font-size:.9rem" x-show="!quiz.review">Guardamos estos errores en <a href="{{ route('practice.errors') }}">Repasar mis errores</a>.</p>
                </section>
            </template>
            <div class="grid2">
                <button class="btn" type="button" @click="quiz.review ? location.reload() : restart()" x-text="quiz.review ? 'Otra ronda' : 'Repetir quiz'">Repetir quiz</button>
                <a class="btn ghost" href="{{ $afterUrl }}">{{ $afterLabel }}</a>
            </div>
        </div>
    </template>

    {{-- Pregunta actual --}}
    <template x-if="!done">
        <div class="quiz">
            <div class="qtop">
                <a class="back" href="{{ $back }}" aria-label="Salir del quiz">@include('partials.icon', ['name' => 'close', 'size' => 20])</a>
                <span class="bar" style="--bc:var(--ok)" role="progressbar" :aria-valuenow="Math.round(progress)" aria-valuemin="0" aria-valuemax="100"><i :style="`width:${progress}%`"></i></span>
                <b style="font-variant-numeric:tabular-nums" x-text="`${i + 1}/${total}`"></b>
            </div>
            <p class="eyebrow"><span x-text="quiz.title"></span> · <span x-text="q.src?.where || quiz.where"></span></p>
            <p class="qtext" x-html="promptHtml"></p>

            <template x-if="q.type === 'input'">
                <form class="stack" style="gap:12px" @submit.prevent="checkTyped()">
                    <input class="answer" :class="answered && (ok ? 'right' : 'wrong')" type="text" x-model="typed" :disabled="answered" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="Escribe tu respuesta" aria-label="Tu respuesta" x-init="$nextTick(() => $el.focus({ preventScroll: true }))">
                    <button type="submit" class="btn block" x-show="!answered" :disabled="!typed.trim()">Comprobar</button>
                </form>
            </template>

            <template x-if="q.type === 'choice' || q.type === 'function'">
                <div class="opts">
                    <template x-for="(o, idx) in q.options" :key="i + '-' + idx">
                        <button type="button" class="opt" :class="optClass(idx)" :disabled="answered" @click="choose(idx)">
                            <template x-if="q.type === 'function'">
                                <span class="row" style="gap:12px"><span class="fnk" :style="`--c:var(--f-${o})`" x-text="o"></span><span x-text="@js($fnNames)[o]"></span></span>
                            </template>
                            <template x-if="q.type !== 'function'">
                                <span class="row" style="gap:12px"><span class="k" x-text="String.fromCharCode(65 + idx)"></span><span x-text="o"></span></span>
                            </template>
                        </button>
                    </template>
                </div>
            </template>

            <template x-if="q.type === 'order'">
                <div class="stack" style="gap:14px">
                    <div class="tray" aria-label="Tu respuesta">
                        <template x-for="(p, j) in picked" :key="'t' + p"><button type="button" class="tok" :disabled="answered" @click="untake(j)" x-text="bank[p].w"></button></template>
                        <span class="muted" style="padding:10px" x-show="!picked.length">Toca las palabras en orden</span>
                    </div>
                    <div class="bank">
                        <template x-for="(b, p) in bank" :key="'b' + i + '-' + p"><button type="button" class="tok" :class="picked.includes(p) && 'used'" :disabled="answered" @click="take(p)" x-text="b.w"></button></template>
                    </div>
                    <button type="button" class="btn block" x-show="!answered" :disabled="picked.length !== bank.length" @click="check()">Comprobar</button>
                </div>
            </template>

            <template x-if="answered">
                <div class="feedback" :class="ok ? 'fb-ok' : 'fb-no'" role="status">
                    <h3 x-text="ok ? '¡Correcto!' : 'Casi. La respuesta es:'"></h3>
                    <p x-show="!ok"><b x-text="correctText"></b></p>
                    <p x-html="q.why"></p>
                    <button type="button" class="btn block" @click="next()" x-text="i + 1 < total ? 'Siguiente' : 'Ver resultado'" x-init="$nextTick(() => $el.focus({ preventScroll: true }))"></button>
                </div>
            </template>
        </div>
    </template>
