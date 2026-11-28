{{-- Bloque reservado para los videos animados (fase siguiente): { "type": "video", "title": "...", "src": "/videos/x.mp4", "poster": "..." } --}}
<section class="block" @if ($anchor) id="{{ $anchor }}" @endif>
    <div class="block-h"><span class="k">Video</span></div>
    <h2>{{ $block['title'] }}</h2>
    <video controls preload="metadata" playsinline style="width:100%;border-radius:14px;background:#000" src="{{ $block['src'] }}" @isset($block['poster']) poster="{{ $block['poster'] }}" @endisset></video>
</section>
