@extends('layouts.app', ['tab' => 'basics', 'back' => route('basics'), 'title' => $basic['title']])

@section('content')
@php
    $jumpLabels = ['vocabulary' => 'Vocabulario', 'grammar' => 'Reglas', 'animation' => 'Paso a paso', 'diagram' => 'Dibujo', 'videos' => 'Video', 'speaking' => 'Frases', 'related' => 'En los libros', 'links' => 'Más práctica'];
    $jumps = collect($basic['blocks'])->pluck('type')->unique()->filter(fn ($t) => isset($jumpLabels[$t]))->map(fn ($t) => [$t, $jumpLabels[$t]])->values();
@endphp
<div class="wrap">
    <div class="sec-hero test">
        <nav class="crumbs" aria-label="Ruta"><a href="{{ route('basics') }}">Lo básico</a><span>›</span><span>{{ $basic['title'] }}</span></nav>
        <div class="row" style="gap:14px;align-items:center">
            <span class="basic-icon" aria-hidden="true">{{ $basic['icon'] }}</span>
            <div style="min-width:0"><h1>{{ $basic['title'] }}</h1><p class="muted" style="margin-top:4px">{{ $basic['summary'] }}</p></div>
        </div>
    </div>
    @if ($jumps->count() > 2)
        <div class="jump"><div class="chips">
            @foreach ($jumps as [$type, $label])<a class="chip" href="#b-{{ $type }}">{{ $label }}</a>@endforeach
        </div></div>
    @endif

    @php $seenTypes = []; @endphp
    @foreach ($basic['blocks'] as $block)
        @php $anchor = in_array($block['type'], $seenTypes) ? null : 'b-'.$block['type']; $seenTypes[] = $block['type']; @endphp
        @includeIf('blocks.'.$block['type'], ['block' => $block, 'anchor' => $anchor, 'quizzes' => []])
    @endforeach

    @php $deckId = 'b-'.$basic['slug']; $deckIds = collect(app(\App\Support\Content::class)->wordDecks())->pluck('id')->all(); @endphp
    @if (in_array($deckId, $deckIds))
        <section class="block">
            <div class="block-h"><span class="k">Practica estas palabras</span></div>
            <div class="modes">
                <a class="mode" href="{{ route('practice.listening', ['mazo' => $deckId]) }}"><span class="pic" aria-hidden="true">🎧</span><b>Escucha</b><span class="muted">Oye y elige</span></a>
                <a class="mode" href="{{ route('practice.speaking', ['mazo' => $deckId]) }}"><span class="pic" aria-hidden="true">🎤</span><b>Pronunciación</b><span class="muted">Dila en voz alta</span></a>
            </div>
        </section>
    @endif
    <div class="grid2">
        @if ($prev)
            <a class="list-link" href="{{ route('basic', $prev['slug']) }}"><span class="t"><span class="muted" style="font-size:.82rem">Anterior</span><b>{{ $prev['icon'] }} {{ $prev['title'] }}</b></span></a>
        @endif
        @if ($next)
            <a class="list-link" href="{{ route('basic', $next['slug']) }}"><span class="t"><span class="muted" style="font-size:.82rem">Siguiente</span><b>{{ $next['icon'] }} {{ $next['title'] }}</b></span><span class="chev">@include('partials.icon', ['name' => 'chev', 'size' => 20])</span></a>
        @endif
    </div>
</div>
@endsection
