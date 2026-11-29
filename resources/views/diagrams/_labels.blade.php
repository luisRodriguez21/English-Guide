{{-- Etiquetas de un dibujo: [x del punto, y del punto, x del texto, y del texto, 'start'|'end'|'middle', inglés, español] --}}
@foreach ($labels as [$px, $py, $lx, $ly, $anchor, $en, $es])
    @php $lineX = $anchor === 'end' ? $lx + 5 : ($anchor === 'start' ? $lx - 5 : $lx); $lineY = $anchor === 'middle' ? $ly + 22 : $ly - 4; @endphp
    <g class="label" role="button" tabindex="0" style="cursor:pointer" @click="$store.speech.say(@js($en))" @keydown.enter="$store.speech.say(@js($en))">
        <line class="lead" x1="{{ $lineX }}" y1="{{ $lineY }}" x2="{{ $px }}" y2="{{ $py }}"/>
        <circle class="dot" cx="{{ $px }}" cy="{{ $py }}" r="3.5"/>
        <text class="en" x="{{ $lx }}" y="{{ $ly }}" text-anchor="{{ $anchor }}">{{ $en }}</text>
        <text class="es" x="{{ $lx }}" y="{{ $ly + 15 }}" text-anchor="{{ $anchor }}">{{ $es }}</text>
    </g>
@endforeach
