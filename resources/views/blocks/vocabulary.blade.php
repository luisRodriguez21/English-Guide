@php
    use App\Support\Content;
    use App\Support\Inline;
    $withImages = collect($block['words'])->contains(fn ($w) => ! empty($w['img']));
    $linkDict = $block['dictionary'] ?? true;
    $say = fn ($w) => $w['say'] ?? preg_replace('/\s*[→(].*$/u', '', Inline::plain($w['en']));
@endphp
<section class="block" @if ($anchor) id="{{ $anchor }}" @endif>
    <div class="block-h"><span class="k">Vocabulario</span></div>
    <h2>{{ $block['title'] }}</h2>
    @isset($block['intro'])<p class="muted">{{ Inline::html($block['intro']) }}</p>@endisset
    @if ($withImages || ($block['tiles'] ?? false))
        <div class="tiles {{ $block['size'] ?? '' }}">
            @foreach ($block['words'] as $w)
                @php $dict = ($w['dict'] ?? $linkDict) ? Content::dictionaryUrl($w['dict'] ?? $w['en']) : null; @endphp
                <div class="tile" role="button" tabindex="0" @click="$store.speech.say(@js($say($w)))" @keydown.enter="$store.speech.say(@js($say($w)))" :class="$store.speech.speaking === @js($say($w)) && 'talking'" aria-label="Escuchar {{ Inline::plain($w['en']) }}">
                    @if (! empty($w['img']))<span class="pic" aria-hidden="true">{{ $w['img'] }}</span>@endif
                    <b>{{ Inline::html($w['en']) }}</b><small>{{ $w['es'] }}</small>
                    @if ($dict)<a class="dict" href="{{ $dict }}" target="_blank" rel="noopener" @click.stop title="Ver “{{ Inline::plain($w['en']) }}” en el diccionario Cambridge" aria-label="Diccionario">📖</a>@endif
                </div>
            @endforeach
        </div>
        <p class="muted" style="font-size:.85rem" x-show="$store.speech.ok">🔊 Toca una tarjeta para escucharla{{ $linkDict ? ' · 📖 abre el diccionario Cambridge' : '' }}.<span x-show="$store.speech.ios"> En iPhone, quita el modo silencio 🔕 para oírla.</span></p>
    @else
        <div class="words">
            @foreach ($block['words'] as $w)
                @php $dict = ($w['dict'] ?? $linkDict) ? Content::dictionaryUrl($w['dict'] ?? $w['en']) : null; @endphp
                <span class="word">
                    <button type="button" class="say" @click="$store.speech.say(@js($say($w)))" x-show="$store.speech.ok" aria-label="Escuchar {{ Inline::plain($w['en']) }}">🔊</button>
                    @if ($dict)<a href="{{ $dict }}" target="_blank" rel="noopener" title="Ver en el diccionario Cambridge">{{ $w['en'] }}</a>@else{{ $w['en'] }}@endif
                    <small>· {{ $w['es'] }}</small>
                </span>
            @endforeach
        </div>
    @endif
</section>
