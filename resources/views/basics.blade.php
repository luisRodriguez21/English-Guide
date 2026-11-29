@extends('layouts.app', ['tab' => 'basics', 'back' => route('home'), 'title' => 'Lo básico'])

@section('content')
<div class="wrap">
    <div class="stack">
        <p class="eyebrow" style="color:var(--accent)">Para todos los niveles</p>
        <h1>Lo básico</h1>
        <p class="muted">Lo que más se usa en inglés, en un solo lugar: números, abecedario, colores, el cuerpo y más. Toca una palabra para escucharla.</p>
    </div>
    <div class="basics-grid">
        @foreach ($basics as $slug => $b)
            <a class="basic-card" href="{{ route('basic', $slug) }}">
                <span class="pic" aria-hidden="true">{{ $b['icon'] }}</span>
                <b>{{ $b['title'] }}</b>
                <span class="muted">{{ $b['summary'] }}</span>
            </a>
        @endforeach
    </div>
</div>
@endsection
