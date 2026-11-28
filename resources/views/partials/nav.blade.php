@php
    $tabs = [
        ['home', 'home', 'Inicio'],
        ['search', 'search', 'Buscar'],
        ['practice', 'practice', 'Practicar'],
        ['review', 'review', $rail ? 'Mi repaso' : 'Repaso'],
    ];
@endphp
@foreach ($tabs as [$route, $icon, $label])
    <a class="tab {{ $active === $route ? 'on' : '' }}" href="{{ route($route) }}" @if ($active === $route) aria-current="page" @endif>
        <span class="ic">@include('partials.icon', ['name' => $icon])</span>{{ $label }}
    </a>
@endforeach
