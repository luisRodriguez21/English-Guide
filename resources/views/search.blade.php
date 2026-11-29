@extends('layouts.app', ['tab' => 'search', 'title' => 'Buscar'])

@section('content')
<div class="wrap" x-data="search(@js($index), @js($synonyms), @js($q), @js($fromUrl))">
    <h1>Buscar</h1>
    <form class="search" role="search" action="{{ route('search') }}" @submit.prevent="$refs.q.blur()">
        @include('partials.icon', ['name' => 'search', 'size' => 22])
        <input x-ref="q" name="q" type="search" x-model="q" @search="q = $event.target.value" value="{{ $q }}" placeholder="Tema, palabra o expresión, en inglés o español" aria-label="Buscar en los 3 libros" autocomplete="off"
               x-init="if (matchMedia('(min-width:960px)').matches) $el.focus()">
    </form>
    <div class="stack" style="gap:8px">
        <div class="chips" aria-label="Filtrar por libro">
            @foreach (['' => 'Todos los libros'] + collect($books)->mapWithKeys(fn ($b, $n) => [(string) $n => $b['title']])->all() as $v => $label)
                <button type="button" class="chip" :class="book === '{{ $v }}' && 'on'" :aria-pressed="(book === '{{ $v }}').toString()" @click="book = '{{ $v }}'">{{ $label }}</button>
            @endforeach
        </div>
        <div class="chips" aria-label="Filtrar por tipo">
            @foreach (['' => 'Todo', 'Lo básico' => 'Lo básico', 'Gramática' => 'Gramática', 'Vocabulario' => 'Vocabulario', 'Phrasal verb' => 'Phrasal verbs', 'Speaking' => 'Speaking', 'Quiz' => 'Quizzes'] as $v => $label)
                <button type="button" class="chip" :class="type === '{{ $v }}' && 'on'" :aria-pressed="(type === '{{ $v }}').toString()" @click="type = '{{ $v }}'">{{ $label }}</button>
            @endforeach
        </div>
    </div>

    <div aria-live="polite">
        <template x-if="idle">
            <div class="empty">
                <b style="color:var(--ink)">Busca en los 3 libros a la vez</b>
                <span>Escribe en inglés o en español. Prueba con:</span>
                <div class="chips" style="flex-wrap:wrap;justify-content:center">
                    @foreach (['noun clauses', 'pasado', 'phrasal verbs', 'there is', 'condicionales', 'comida'] as $t)
                        <button type="button" class="chip" @click="q = @js($t)">{{ $t }}</button>
                    @endforeach
                </div>
            </div>
        </template>
        <template x-if="!idle && results.length">
            <div>
                <div class="section-h" style="margin-bottom:10px">
                    <p class="muted" x-text="browsing ? `${results.length} temas` : (results.length === 60 ? 'Más de 60 resultados' : results.length + (results.length === 1 ? ' resultado' : ' resultados'))"></p>
                    <button type="button" class="chip" @click="clear()">Limpiar</button>
                </div>
                <div class="res">
                    <template x-for="(r, idx) in results" :key="idx + r.href + r.text">
                        <a :href="r.href">
                            <span class="where"><span class="dot" :style="r.book ? `background:var(--b${r.book})` : 'background:var(--sun)'"></span><span x-text="r.book ? `Libro ${r.book} · ${r.section}` : 'Lo básico'"></span><span class="tag" x-text="r.type"></span></span>
                            <span x-html="hl(r.text)"></span>
                            <template x-if="r.extra"><span class="muted" style="font-size:.88rem" x-html="hl(r.extra)"></span></template>
                        </a>
                    </template>
                </div>
            </div>
        </template>
        <template x-if="!idle && !results.length">
            <div class="empty">
                <b style="color:var(--ink)" x-text="q.trim() ? `No encontramos “${q}”` : 'No hay temas con estos filtros'"></b>
                <span>Prueba con otra palabra o quita los filtros de libro y tipo.</span>
                <button type="button" class="btn ghost" @click="clear()">Empezar de nuevo</button>
            </div>
        </template>
    </div>
</div>
@endsection
