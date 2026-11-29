<svg viewBox="0 0 560 600" role="img" aria-label="Dibujo del cuerpo humano con el nombre de sus partes en inglés y español">
    <defs>
        <g id="body-shape">
            <circle cx="280" cy="78" r="42"/>
            <ellipse cx="238" cy="82" rx="8" ry="12"/><ellipse cx="322" cy="82" rx="8" ry="12"/>
            <rect x="265" y="112" width="30" height="30" rx="6"/>
            <rect x="203" y="135" width="40" height="178" rx="20" transform="rotate(12 223 150)"/>
            <rect x="317" y="135" width="40" height="178" rx="20" transform="rotate(-12 337 150)"/>
            <circle cx="182" cy="328" r="20"/><circle cx="378" cy="328" r="20"/>
            <rect x="220" y="135" width="120" height="180" rx="30"/>
            <rect x="231" y="290" width="44" height="215" rx="20"/><rect x="285" y="290" width="44" height="215" rx="20"/>
            <ellipse cx="247" cy="512" rx="34" ry="15"/><ellipse cx="313" cy="512" rx="34" ry="15"/>
        </g>
    </defs>
    <use href="#body-shape" style="fill:var(--ink);stroke:var(--ink);stroke-width:5"/>
    <use href="#body-shape" style="fill:var(--sunk);stroke:none"/>
    <g class="detail">
        <path d="M240 62c10-30 70-32 80 0c-10-12-25-16-40-10c-15-6-30-2-40 10z" style="fill:var(--ink)"/>
        <circle cx="265" cy="80" r="3.5" style="fill:var(--ink)"/><circle cx="295" cy="80" r="3.5" style="fill:var(--ink)"/>
        <path d="M280 84v12h-5"/><path d="M267 104c8 7 18 7 26 0"/>
        <path d="M280 180v80"/><circle cx="280" cy="250" r="2.5" style="fill:var(--ink)"/>
        <path d="M240 410h28M292 410h28"/>
    </g>
    @include('diagrams._labels', ['labels' => [
        [252, 55, 150, 40, 'end', 'head', 'cabeza'],
        [300, 46, 410, 34, 'start', 'hair', 'pelo / cabello'],
        [265, 80, 150, 86, 'end', 'eye', 'ojo'],
        [238, 86, 150, 128, 'end', 'ear', 'oreja'],
        [281, 92, 410, 78, 'start', 'nose', 'nariz'],
        [281, 106, 410, 118, 'start', 'mouth', 'boca'],
        [290, 128, 410, 158, 'start', 'neck', 'cuello'],
        [228, 148, 150, 172, 'end', 'shoulder', 'hombro'],
        [305, 185, 410, 198, 'start', 'chest', 'pecho'],
        [214, 210, 150, 215, 'end', 'arm', 'brazo'],
        [205, 255, 150, 258, 'end', 'elbow', 'codo'],
        [300, 252, 410, 250, 'start', 'stomach', 'estómago'],
        [182, 330, 150, 345, 'end', 'hand', 'mano'],
        [280, 302, 410, 300, 'start', 'hip', 'cadera'],
        [306, 360, 410, 365, 'start', 'leg', 'pierna'],
        [252, 410, 150, 412, 'end', 'knee', 'rodilla'],
        [313, 488, 410, 470, 'start', 'ankle', 'tobillo'],
        [313, 515, 410, 530, 'start', 'foot (feet)', 'pie (pies)'],
        [232, 518, 150, 520, 'end', 'toes', 'dedos del pie'],
    ]])
</svg>
