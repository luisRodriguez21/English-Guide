@php use App\Support\Inline; @endphp
<section class="block" @if ($anchor) id="{{ $anchor }}" @endif>
    <div class="block-h"><span class="k">Speaking</span></div>
    <h2>{{ $block['title'] }}</h2>
    @if (! empty($block['dialog']))
        <div class="dialog">
            @foreach ($block['dialog'] as $line)
                <p><b>{{ $line['who'] }}</b><span>{{ Inline::html($line['en']) }}@if (! empty($line['es']))<span class="muted" style="display:block;font-size:.86rem">{{ $line['es'] }}</span>@endif</span></p>
            @endforeach
        </div>
    @endif
    @if (! empty($block['items']))
        <ul class="ex">@foreach ($block['items'] as $item)<li>{{ Inline::html($item) }}</li>@endforeach</ul>
        <p class="muted" style="font-size:.9rem">Completa las partes resaltadas con tu propia idea y dilo en voz alta.</p>
    @endif
</section>
