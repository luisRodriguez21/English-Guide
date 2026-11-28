<section class="block" @if ($anchor) id="{{ $anchor }}" @endif>
    <div class="block-h"><span class="k">Video</span></div>
    <h2>{{ $block['title'] ?? 'Míralo explicado' }}</h2>
    <div class="videos">
        @foreach ($block['items'] as $v)
            <figure class="video" x-data="{ play: false }">
                <div class="frame">
                    <template x-if="play">
                        <iframe src="https://www.youtube-nocookie.com/embed/{{ $v['youtube'] }}?autoplay=1&rel=0" title="{{ $v['title'] }}" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe>
                    </template>
                    <button type="button" class="poster" x-show="!play" @click="play = true" aria-label="Reproducir: {{ $v['title'] }}">
                        <img src="https://i.ytimg.com/vi/{{ $v['youtube'] }}/hqdefault.jpg" alt="" loading="lazy">
                        <span class="playbtn">@include('partials.icon', ['name' => 'play', 'size' => 30])</span>
                        @isset($v['duration'])<span class="dur">{{ $v['duration'] }}</span>@endisset
                    </button>
                </div>
                <figcaption>
                    <b>{{ $v['title'] }}</b>
                    <span class="muted">{{ $v['channel'] }} · <a href="https://www.youtube.com/watch?v={{ $v['youtube'] }}" target="_blank" rel="noopener">Abrir en YouTube</a></span>
                    @isset($v['note'])<span>{{ \App\Support\Inline::html($v['note']) }}</span>@endisset
                </figcaption>
            </figure>
        @endforeach
    </div>
</section>
