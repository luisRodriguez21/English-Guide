@extends('layouts.app', ['tab' => 'basics', 'back' => route('home'), 'title' => 'Lo básico'])

@section('content')
<div class="wrap">
    <div class="stack">
        <p class="eyebrow" style="color:var(--accent)">Para todos los niveles</p>
        <h1>Lo básico</h1>
        <p class="muted">Lo que más se usa y se consulta en inglés, en un solo lugar. Dentro de cada tema, toca una palabra para escucharla.</p>
    </div>
    @foreach (['vocabulario' => ['Vocabulario', 'Palabras de todos los días, con dibujo y pronunciación.'], 'gramatica' => ['Gramática rápida', 'Cada tema en pocas líneas: qué es, cómo se forma y ejemplos.']] as $group => [$label, $desc])
        @php $items = collect($basics)->where('group', $group); @endphp
        @if ($items->isNotEmpty())
            <section class="stack" id="{{ $group }}">
                <div><h2>{{ $label }}</h2><p class="muted" style="font-size:.9rem">{{ $desc }}</p></div>
                <div class="basics-grid">
                    @foreach ($items as $slug => $b)
                        <a class="basic-card" href="{{ route('basic', $slug) }}">
                            <span class="pic" aria-hidden="true">{{ $b['icon'] }}</span>
                            <b>{{ $b['title'] }}</b>
                            <span class="muted">{{ $b['summary'] }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    @endforeach
</div>
@endsection
