@php use App\Support\Inline; @endphp
<section class="block" @if ($anchor) id="{{ $anchor }}" @endif>
    <div class="block-h"><span class="k">Speaking</span></div>
    <h2>{{ $block['title'] }}</h2>
    <ul class="ex">@foreach ($block['items'] as $item)<li>{{ Inline::html($item) }}</li>@endforeach</ul>
    <p class="muted" style="font-size:.9rem">Completa las partes resaltadas con tu propia idea y dilo en voz alta.</p>
</section>
