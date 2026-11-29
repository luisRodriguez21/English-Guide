@php use App\Support\Inline; @endphp
<section class="block" @if ($anchor) id="{{ $anchor }}" @endif>
    <div class="block-h"><span class="k">Expresiones</span></div>
    <h2>{{ $block['title'] }}</h2>
    <p class="muted">Toca cada una para ver su significado{{ collect($block['items'])->contains(fn ($p) => ! empty($p['forms'])) ? ', sus formas' : '' }} y un ejemplo.</p>
    <div class="pv">
        @foreach ($block['items'] as $i => $p)
            <details class="pv-item" @if ($i === 0) open @endif>
                <summary><b>{{ $p['verb'] }}</b><span class="es">{{ $p['es'] }}</span></summary>
                <div class="pv-body">
                    <p><i>{{ $p['meaning'] }}</i></p>
                    @if (! empty($p['forms']))
                    <div class="forms">
                        @foreach (['base' => 'base', 'third' => 'he/she/it', 'past' => 'past', 'participle' => 'participle', 'ing' => '-ing'] as $key => $label)
                            <div><small>{{ $label }}</small><span>{{ $p['forms'][$key] }}</span></div>
                        @endforeach
                    </div>
                    @endif
                    <p>{{ Inline::html($p['example']) }}</p>
                </div>
            </details>
        @endforeach
    </div>
</section>
