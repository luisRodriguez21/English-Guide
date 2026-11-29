{{-- Enlaces a las secciones de los libros donde se ve el tema: { "type": "related", "items": [[1, "5A"], [2, "3A"]] } --}}
@php $content = app(\App\Support\Content::class); @endphp
<section class="block" @if ($anchor) id="{{ $anchor }}" @endif>
    <div class="block-h"><span class="k">En los libros</span></div>
    <h2>{{ $block['title'] ?? 'Dónde se ve en clase' }}</h2>
    <div class="grid2">
        @foreach ($block['items'] as [$n, $id])
            @php $found = $content->section($n, $id); @endphp
            @if ($found)
                <a class="list-link" href="{{ \App\Support\Content::sectionUrl($n, $id) }}">
                    <span class="dot" style="background:var(--b{{ $n }});width:12px;height:12px"></span>
                    <span class="t"><span class="muted" style="font-size:.82rem">Libro {{ $n }} · {{ $id }}</span><b>{{ $content->sectionTitle($found['section'], $found['rich']) }}</b></span>
                    <span class="chev">@include('partials.icon', ['name' => 'chev', 'size' => 20])</span>
                </a>
            @endif
        @endforeach
    </div>
</section>
