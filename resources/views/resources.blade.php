@extends('layouts.app', ['tab' => 'resources', 'title' => 'Recursos'])

@section('content')
@php
    $sites = [
        ['Cambridge Dictionary', 'https://dictionary.cambridge.org/dictionary/english-spanish/', 'Diccionario inglés–español con pronunciación británica y americana. Es el que usamos en clase; cada palabra del vocabulario abre aquí.'],
        ['Cambridge Grammar', 'https://dictionary.cambridge.org/grammar/british-grammar/', 'Explicaciones de gramática en inglés, con ejemplos. Para cuando quieras leer el tema completo.'],
        ['Englisch-hilfen.de', 'https://www.englisch-hilfen.de/en/', 'Miles de ejercicios cortos que se corrigen solos, por tema y por nivel. Lo usa un profe del curso.'],
        ['Englisch-hilfen · ejercicios por nivel', 'https://www.englisch-hilfen.de/en/exercises_list/levels.htm', 'Ejercicios ordenados de principiante a avanzado.'],
    ];
    $channels = [
        ['Francisco Ochoa Inglés Fácil', 'Gramática paso a paso, con muchos ejemplos.'],
        ['Inglés con el Güero', 'Explicaciones largas y claras, buenas para entender el porqué.'],
        ['Alejo Lopera Inglés', 'Videos cortos (2–5 min) de un solo tema.'],
        ['Mr. Rivera', 'Gramática con ejercicios en el mismo video.'],
        ['Inglés Paso a Paso con Lucie', 'Vocabulario por temas con pronunciación.'],
        ['Ingles Fácil - ALEMA', 'Oraciones de ejemplo con traducción.'],
        ['Inglés Para Perezosos', 'Gramática de nivel intermedio-alto (B2) explicada en español.'],
        ['Anoder Aprende Inglés', 'Explicaciones muy cortas (2–5 min) de un tema.'],
        ['BBC Learning English', 'Clases de 1–3 minutos en inglés, con ejemplos.'],
    ];
@endphp
<div class="wrap">
    <div class="stack"><h1>Recursos</h1><p class="muted">Las páginas y canales que usamos en esta guía. Todo es gratis y se abre en otra pestaña.</p></div>
    <section class="stack">
        <h2>Páginas</h2>
        @foreach ($sites as [$name, $url, $desc])
            <a class="list-link ext" href="{{ $url }}" target="_blank" rel="noopener">
                <span class="t"><b>{{ $name }}</b><span class="muted" style="font-size:.88rem">{{ $desc }}</span></span>
                <span class="chev">@include('partials.icon', ['name' => 'external', 'size' => 18])</span>
            </a>
        @endforeach
    </section>
    <section class="stack">
        <h2>Canales de YouTube</h2>
        <p class="muted">Cada sección trae uno o dos videos elegidos de estos canales, en español.</p>
        @foreach ($channels as [$name, $desc])
            <a class="list-link ext" href="https://www.youtube.com/results?search_query={{ urlencode($name) }}" target="_blank" rel="noopener">
                <span class="tag">YouTube</span>
                <span class="t"><b>{{ $name }}</b><span class="muted" style="font-size:.88rem">{{ $desc }}</span></span>
                <span class="chev">@include('partials.icon', ['name' => 'external', 'size' => 18])</span>
            </a>
        @endforeach
    </section>
    <p class="ref">Los videos y páginas son de sus autores; aquí solo los enlazamos. Las explicaciones, ejemplos y quizzes de English Guide son propios.</p>
</div>
@endsection
