{{-- Dibujo etiquetado (SVG propio en resources/views/diagrams/<svg>.blade.php). --}}
<section class="block" @if ($anchor) id="{{ $anchor }}" @endif>
    <div class="block-h"><span class="k">Dibujo</span></div>
    <h2>{{ $block['title'] }}</h2>
    <figure class="diagram">
        @include('diagrams.'.$block['svg'])
        @isset($block['caption'])<figcaption class="muted">{{ \App\Support\Inline::html($block['caption']) }}</figcaption>@endisset
    </figure>
</section>
