<svg viewBox="-60 10 600 430" role="img" aria-label="Dibujo de una mano con el nombre de cada dedo en inglés y español">
    <defs>
        <g id="hand-shape">
            <rect x="162" y="150" width="30" height="100" rx="15"/>
            <rect x="197" y="105" width="33" height="130" rx="16"/>
            <rect x="235" y="88" width="34" height="145" rx="17"/>
            <rect x="274" y="110" width="33" height="125" rx="16"/>
            <rect x="296" y="220" width="36" height="115" rx="18" transform="rotate(40 314 330)"/>
            <rect x="160" y="200" width="150" height="160" rx="40"/>
            <rect x="182" y="330" width="106" height="85" rx="12"/>
        </g>
    </defs>
    <use href="#hand-shape" style="fill:var(--ink);stroke:var(--ink);stroke-width:5"/>
    <use href="#hand-shape" style="fill:var(--sunk);stroke:none"/>
    {{-- uñas y nudillos --}}
    <g class="detail">
        <rect x="168" y="156" width="18" height="16" rx="6"/><rect x="204" y="111" width="19" height="18" rx="7"/>
        <rect x="242" y="94" width="20" height="18" rx="7"/><rect x="281" y="116" width="19" height="18" rx="7"/>
        <path d="M166 205h22M201 190h25M239 188h26M278 190h25M166 222h22M201 210h25M239 208h26M278 210h25"/>
        <path d="M192 300c25 20 70 22 100 -5"/>
    </g>
    @include('diagrams._labels', ['labels' => [
        [177, 200, 118, 150, 'end', 'little finger (pinky)', 'meñique'],
        [213, 150, 118, 95, 'end', 'ring finger', 'anular'],
        [252, 120, 252, 34, 'middle', 'middle finger', 'dedo medio (cordial)'],
        [290, 152, 400, 160, 'start', 'index finger', 'índice'],
        [291, 124, 400, 100, 'start', 'nail', 'uña'],
        [368, 262, 410, 245, 'start', 'thumb', 'pulgar'],
        [228, 260, 118, 280, 'end', 'palm', 'palma'],
        [215, 300, 118, 335, 'end', 'knuckles / lines', 'nudillos / líneas'],
        [235, 395, 118, 400, 'end', 'wrist', 'muñeca'],
    ]])
</svg>
