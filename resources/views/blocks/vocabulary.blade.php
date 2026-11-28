@php
    use App\Support\Content;
    $withImages = collect($block['words'])->contains(fn ($w) => ! empty($w['img']));
    $linkDict = $block['dictionary'] ?? true;
@endphp
<section class="block" @if ($anchor) id="{{ $anchor }}" @endif>
    <div class="block-h"><span class="k">Vocabulario</span></div>
    <h2>{{ $block['title'] }}</h2>
    @isset($block['intro'])<p class="muted">{{ \App\Support\Inline::html($block['intro']) }}</p>@endisset
    @if ($withImages)
        <div class="tiles">
            @foreach ($block['words'] as $w)
                @php $dict = ($w['dict'] ?? $linkDict) ? Content::dictionaryUrl($w['dict'] ?? $w['en']) : null; @endphp
                <{{ $dict ? 'a' : 'div' }} class="tile" @if ($dict) href="{{ $dict }}" target="_blank" rel="noopener" title="Ver “{{ $w['en'] }}” en el diccionario Cambridge" @endif>
                    @if (! empty($w['img']))<span class="pic" aria-hidden="true">{{ $w['img'] }}</span>@endif
                    <b>{{ $w['en'] }}</b><small>{{ $w['es'] }}</small>
                </{{ $dict ? 'a' : 'div' }}>
            @endforeach
        </div>
    @else
        <div class="words">
            @foreach ($block['words'] as $w)
                @php $dict = ($w['dict'] ?? $linkDict) ? Content::dictionaryUrl($w['dict'] ?? $w['en']) : null; @endphp
                @if ($dict)
                    <a class="word" href="{{ $dict }}" target="_blank" rel="noopener" title="Ver “{{ $w['en'] }}” en el diccionario Cambridge">{{ $w['en'] }} <small>· {{ $w['es'] }}</small></a>
                @else
                    <span class="word">{{ $w['en'] }} <small>· {{ $w['es'] }}</small></span>
                @endif
            @endforeach
        </div>
    @endif
    @if ($linkDict)<p class="muted" style="font-size:.85rem">Toca una palabra para ver su pronunciación en el diccionario Cambridge.</p>@endif
</section>
