<section class="block" @if ($anchor) id="{{ $anchor }}" @endif>
    <div class="block-h"><span class="k">Vocabulario</span></div>
    <h2>{{ $block['title'] }}</h2>
    <div class="words">
        @foreach ($block['words'] as $w)<span class="word">{{ $w['en'] }} <small>· {{ $w['es'] }}</small></span>@endforeach
    </div>
</section>
