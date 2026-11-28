<section class="block" @if ($anchor) id="{{ $anchor }}" @endif>
    <div class="block-h"><span class="k">Para saber más</span></div>
    <h2>{{ $block['title'] ?? 'Practica en otras páginas' }}</h2>
    <div class="stack" style="gap:8px">
        @foreach ($block['items'] as $l)
            <a class="list-link ext" href="{{ $l['url'] }}" target="_blank" rel="noopener">
                <span class="tag">{{ \App\Support\Content::sourceName($l['url']) }}</span>
                <span class="t"><b>{{ $l['title'] }}</b>@isset($l['note'])<span class="muted" style="font-size:.88rem">{{ $l['note'] }}</span>@endisset</span>
                <span class="chev">@include('partials.icon', ['name' => 'external', 'size' => 18])</span>
            </a>
        @endforeach
    </div>
</section>
