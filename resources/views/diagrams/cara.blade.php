<svg viewBox="0 0 520 400" role="img" aria-label="Dibujo de una cara con sus partes en inglés y español">
    <defs>
        <g id="face-shape">
            <ellipse cx="260" cy="205" rx="115" ry="140"/>
            <ellipse cx="148" cy="210" rx="16" ry="30"/><ellipse cx="372" cy="210" rx="16" ry="30"/>
            <rect x="225" y="330" width="70" height="60" rx="10"/>
        </g>
    </defs>
    <use href="#face-shape" style="fill:var(--ink);stroke:var(--ink);stroke-width:5"/>
    <use href="#face-shape" style="fill:var(--sunk);stroke:none"/>
    <g class="detail">
        <path d="M150 170c0-110 220-110 220 0c-20-50-80-70-110-60c-30-10-90 10-110 60z" style="fill:var(--ink)"/>
        <path d="M200 168c12-8 30-8 40 0M280 168c12-8 30-8 40 0"/>
        <ellipse cx="220" cy="195" rx="16" ry="9"/><circle cx="220" cy="195" r="5" style="fill:var(--ink)"/>
        <ellipse cx="300" cy="195" rx="16" ry="9"/><circle cx="300" cy="195" r="5" style="fill:var(--ink)"/>
        <path d="M260 200v42c-6 6-16 6-20 0M260 242c6 6 16 6 20 0"/>
        <path d="M225 285c20 12 50 12 70 0c-20-8-50-8-70 0z"/>
        <path d="M232 320c18 10 38 10 56 0"/>
    </g>
    @include('diagrams._labels', ['labels' => [
        [300, 80, 410, 50, 'start', 'hair', 'pelo'],
        [190, 120, 110, 60, 'end', 'forehead', 'frente'],
        [220, 166, 110, 130, 'end', 'eyebrow', 'ceja'],
        [214, 195, 110, 190, 'end', 'eye', 'ojo'],
        [300, 191, 410, 140, 'start', 'eyelashes', 'pestañas'],
        [148, 230, 110, 250, 'end', 'ear', 'oreja'],
        [265, 235, 410, 215, 'start', 'nose', 'nariz'],
        [315, 245, 410, 265, 'start', 'cheek', 'mejilla'],
        [240, 286, 110, 300, 'end', 'lips / mouth', 'labios / boca'],
        [260, 330, 410, 330, 'start', 'chin', 'barbilla'],
        [240, 365, 110, 370, 'end', 'neck', 'cuello'],
    ]])
</svg>
