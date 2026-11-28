@php use App\Support\Inline; @endphp
<section class="block" @if ($anchor) id="{{ $anchor }}" @endif>
    <div class="block-h"><span class="k">Gramática</span></div>
    <h2>{{ $block['title'] }}</h2>
    @isset($block['explain'])<p class="explain">{{ Inline::html($block['explain']) }}</p>@endisset

    @if (! empty($block['formula']))
        <div class="formula">@foreach ($block['formula'] as $f)<span>{{ Inline::html($f) }}</span>@endforeach</div>
    @endif

    @if (! empty($block['functions']))
        <div class="stack">
            @foreach ($block['functions'] as $f)
                <div class="topic" style="flex-direction:column;gap:6px">
                    <span class="row" style="gap:10px"><span class="fnk" style="--c:var(--f-{{ $f['code'] }})">{{ $f['code'] }}</span><b>{{ $f['name'] }}</b></span>
                    <span class="muted">{{ Inline::html($f['hint']) }}</span>
                    <span>{{ Inline::html($f['example']) }}</span>
                </div>
            @endforeach
        </div>
    @endif

    @if (! empty($block['examples']))
        <ul class="ex">
            @foreach ($block['examples'] as $ex)
                <li>
                    @if (! empty($ex['from']))<span class="from">{{ Inline::html($ex['from']) }}</span>@endif
                    {{ Inline::html($ex['en']) }}
                    @isset($ex['es'])<span class="es">{{ $ex['es'] }}</span>@endisset
                </li>
            @endforeach
        </ul>
    @endif

    @if (! empty($block['table']))
        <div class="tbl"><table>
            <thead><tr>@foreach ($block['table']['columns'] as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach ($block['table']['rows'] as $row)
                    <tr>@foreach ($row as $j => $cell)<td @class(['f' => $j < count($row) - 1])>{{ Inline::html($cell) }}</td>@endforeach</tr>
                @endforeach
            </tbody>
        </table></div>
    @endif

    @isset($block['tip'])<div class="tip"><b>Truco</b><span>{{ Inline::html($block['tip']) }}</span></div>@endisset

    @isset($block['common_error'])
        <div class="warn"><span class="x">Error común</span><span>{{ Inline::html($block['common_error']['wrong']) }}<br>{{ Inline::html($block['common_error']['right']) }}</span></div>
    @endisset
</section>
