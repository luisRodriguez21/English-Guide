import Alpine from 'alpinejs';

/* ---------- almacenamiento local (sin cuentas: todo vive en este navegador) ---------- */
export const store = {
    get(key, fallback) {
        try {
            const v = localStorage.getItem('eg-' + key);
            return v == null ? fallback : JSON.parse(v);
        } catch (e) {
            return fallback;
        }
    },
    set(key, value) {
        try {
            localStorage.setItem('eg-' + key, JSON.stringify(value));
        } catch (e) {}
    },
    remove(key) {
        try {
            localStorage.removeItem('eg-' + key);
        } catch (e) {}
    },
};
window.egStore = store;

const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[c]);
const norm = (s) => String(s ?? '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
const shuffle = (a) => {
    a = [...a];
    for (let i = a.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [a[i], a[j]] = [a[j], a[i]];
    }
    return a;
};

/* ---------- preferencias: tema y letra grande ---------- */
const darkQuery = window.matchMedia('(prefers-color-scheme: dark)');

Alpine.store('prefs', {
    theme: store.get('theme', null), // null = seguir al sistema
    systemDark: darkQuery.matches,
    big: store.get('big', false),

    get dark() {
        return this.theme ? this.theme === 'dark' : this.systemDark;
    },
    toggleTheme() {
        const next = this.dark ? 'light' : 'dark';
        // Si el usuario vuelve al mismo tema que el sistema, dejamos de forzarlo y volvemos a seguir al sistema.
        this.theme = next === (this.systemDark ? 'dark' : 'light') ? null : next;
        this.theme ? store.set('theme', this.theme) : store.remove('theme');
        this.apply();
    },
    toggleBig() {
        this.big = !this.big;
        store.set('big', this.big);
        this.apply();
    },
    apply() {
        const root = document.documentElement;
        this.theme ? (root.dataset.theme = this.theme) : delete root.dataset.theme;
        root.classList.toggle('big', this.big);
        document.querySelector('meta[name="theme-color"]')?.setAttribute('content', this.dark ? '#102238' : '#FFFFFF');
    },
});
darkQuery.addEventListener('change', (e) => {
    Alpine.store('prefs').systemDark = e.matches;
    Alpine.store('prefs').apply();
});

/* ---------- pronunciación con la voz del dispositivo (Web Speech API, sin audios propios) ---------- */
Alpine.store('speech', {
    ok: 'speechSynthesis' in window,
    ios: /iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1),
    speaking: null,
    voice: null,
    hint: null, // aviso cuando no suena (modo silencio en iPhone, navegador sin voces…)
    _u: null,
    _timer: null,
    pickVoice() {
        const voices = window.speechSynthesis.getVoices().filter((v) => /^en[-_]/i.test(v.lang));
        this.voice = voices.find((v) => /en[-_]US/i.test(v.lang) && /samantha|google|natural/i.test(v.name)) || voices.find((v) => /en[-_]US/i.test(v.lang)) || voices[0] || null;
    },
    clean(text) {
        // "foot / feet" → "foot, feet"; "(pinky)" se lee; "…" y símbolos se quitan.
        return String(text).replace(/\s*\/\s*/g, ', ').replace(/[…=*~]/g, '').replace(/\s+/g, ' ').trim();
    },
    say(text) {
        if (!text) return;
        if (!this.ok) return this.warn('Tu navegador no puede leer en voz alta. Prueba con Chrome o Safari.');
        const synth = window.speechSynthesis;
        if (!this.voice) this.pickVoice();
        if (synth.speaking || synth.pending) synth.cancel();
        if (synth.paused) synth.resume();
        const u = new SpeechSynthesisUtterance(this.clean(text));
        u.lang = this.voice?.lang || 'en-US';
        if (this.voice) u.voice = this.voice;
        u.rate = 0.85;
        let started = false;
        const id = (this._n = (this._n || 0) + 1);
        const mine = () => id === this._n; // ignora eventos de una frase anterior que se canceló
        u.onstart = () => { started = true; this.hint = null; };
        u.onend = () => { if (mine()) this.speaking = null; };
        u.onerror = (e) => {
            if (!mine()) return;
            this.speaking = null;
            if (e.error !== 'interrupted' && e.error !== 'canceled') this.warn();
        };
        this._u = u; // evita que el navegador descarte la frase antes de leerla
        this.speaking = text;
        synth.speak(u);
        clearTimeout(this._timer);
        this._timer = setTimeout(() => { if (!started && mine()) { this.speaking = null; this.warn(); } }, 2500);
    },
    warn(msg) {
        const noVoices = this.ok && window.speechSynthesis.getVoices().length === 0;
        this.hint = msg || (noVoices
            ? 'Tu navegador no tiene voces instaladas (pasa en Brave con protección estricta). Prueba en Chrome o Safari.'
            : 'No se escuchó. En iPhone quita el modo silencio 🔕 y sube el volumen; en compu revisa el sonido.');
        clearTimeout(this._hintTimer);
        this._hintTimer = setTimeout(() => (this.hint = null), 7000);
    },
});
if ('speechSynthesis' in window) window.speechSynthesis.onvoiceschanged = () => Alpine.store('speech').pickVoice();

/* ---------- avance: secciones vistas y "sigue donde te quedaste" ---------- */
Alpine.store('progress', {
    visited: store.get('visited', []),
    last: store.get('last', null),
    best: store.get('best', {}),
    seen(key) {
        return this.visited.includes(key);
    },
    countFor(book) {
        return this.visited.filter((k) => k.startsWith(book + '-')).length;
    },
    visit(book, id, title, url) {
        const key = book + '-' + id;
        if (!this.visited.includes(key)) {
            this.visited = [...this.visited, key];
            store.set('visited', this.visited);
        }
        this.last = { n: book, id, title, url };
        store.set('last', this.last);
    },
});

/* ---------- buscador bilingüe ---------- */
Alpine.data('search', (index, synonyms, initial, fromUrl) => ({
    // Si la URL trae ?q= se respeta (aunque venga vacío); si no, se recupera la última búsqueda.
    q: fromUrl ? initial : store.get('q', ''),
    book: '',
    type: '',
    items: index.map((r) => ({ ...r, k: norm(r.text + ' ' + (r.extra || '')) })),
    // Sinónimos con varias palabras ("voz pasiva") se resuelven antes de partir en palabras.
    phrases: Object.entries(synonyms).filter(([es]) => es.includes(' ')),
    syn: synonyms,

    init() {
        this.$watch('q', (v) => store.set('q', v));
    },
    tokens() {
        let s = norm(this.q);
        const extra = [];
        for (const [es, en] of this.phrases) {
            if (s.includes(es)) {
                s = s.replace(es, ' ');
                extra.push(norm(en));
            }
        }
        return [...s.split(/\s+/).filter(Boolean).map((t) => [t, this.syn[t] ? norm(this.syn[t]) : null]), ...extra.map((t) => [t, null])];
    },
    get browsing() {
        return !this.q.trim() && (this.book || this.type);
    },
    get idle() {
        return !this.q.trim() && !this.book && !this.type;
    },
    get results() {
        const toks = this.tokens();
        if (!toks.length && !this.browsing) return [];
        return this.items
            .filter((r) => (!this.book || String(r.book) === this.book) && (!this.type || r.type === this.type))
            .filter((r) => toks.every(([t, en]) => r.k.includes(t) || (en && r.k.includes(en))))
            .sort((a, b) => (this.browsing ? 0 : (b.type === 'Quiz') - (a.type === 'Quiz') || (b.type === 'Phrasal verb') - (a.type === 'Phrasal verb') || b.book - a.book))
            .slice(0, this.browsing ? 1000 : 60);
    },
    clear() {
        this.q = '';
        this.book = '';
        this.type = '';
        this.$refs.q.focus();
    },
    hl(text) {
        text = String(text ?? '');
        const words = this.tokens()
            .flat()
            .filter((t) => t && t.length > 1);
        const plain = norm(text);
        // Sin acentos se compara sobre el texto normalizado; si el largo cambia, no resaltamos.
        if (!words.length || plain.length !== text.length) return esc(text);
        const marks = new Array(text.length).fill(false);
        for (const w of words) {
            for (let i = plain.indexOf(w); i !== -1; i = plain.indexOf(w, i + w.length)) {
                for (let j = i; j < i + w.length; j++) marks[j] = true;
            }
        }
        let res = '';
        for (let i = 0; i < text.length; i++) {
            if (marks[i] && !marks[i - 1]) res += '<mark>';
            res += esc(text[i]);
            if (marks[i] && !marks[i + 1]) res += '</mark>';
        }
        return res;
    },
}));

/* ---------- quiz con corrección inmediata ---------- */
Alpine.data('quiz', (quiz) => ({
    quiz,
    i: 0,
    right: 0,
    answered: false,
    ok: false,
    pick: null,
    typed: '',
    picked: [],
    bank: [],
    misses: [],
    done: false,

    init() {
        this.prepare();
    },
    get q() {
        return this.quiz.questions[this.i];
    },
    get total() {
        return this.quiz.questions.length;
    },
    get progress() {
        return ((this.i + (this.answered ? 1 : 0)) / this.total) * 100;
    },
    get promptHtml() {
        const filled = this.q.type === 'input' ? this.q.answer : this.q.options?.[this.q.answer];
        const blank = `<span class="blank">${this.answered && filled != null ? esc(filled) : '&nbsp;'}</span>`;
        return this.q.prompt.replace('___', blank);
    },
    get correctText() {
        return this.q.type === 'order' || this.q.type === 'input' ? this.q.answer : this.q.options[this.q.answer];
    },
    prepare() {
        this.answered = false;
        this.pick = null;
        this.picked = [];
        this.typed = '';
        this.bank = this.q.type === 'order' ? shuffle(this.q.words.map((w, i) => ({ w, i }))) : [];
    },
    optClass(idx) {
        if (!this.answered) return '';
        if (idx === this.q.answer) return 'right';
        return idx === this.pick ? 'wrong' : '';
    },
    choose(idx) {
        if (this.answered) return;
        this.pick = idx;
        this.finish(idx === this.q.answer);
    },
    take(p) {
        if (!this.answered && !this.picked.includes(p)) this.picked.push(p);
    },
    untake(j) {
        if (!this.answered) this.picked.splice(j, 1);
    },
    checkTyped() {
        if (this.answered || !this.typed.trim()) return;
        const clean = (t) => norm(t).replace(/[’']/g, "'").replace(/[.!?]+$/, '').replace(/\s+/g, ' ').trim();
        const ok = [this.q.answer, ...(this.q.accept || [])].some((a) => clean(a) === clean(this.typed));
        this.finish(ok);
    },
    check() {
        this.finish(this.picked.map((p) => this.bank[p].w).join(' ') === this.q.answer);
    },
    finish(ok) {
        this.answered = true;
        this.ok = ok;
        if (ok) {
            this.right++;
            return;
        }
        const miss = { q: this.q.plain, ans: this.correctText, why: this.q.why, where: this.quiz.where, quiz: this.quiz.id };
        this.misses.push(miss);
        const errors = store.get('errors', []).filter((e) => !(e.quiz === miss.quiz && e.q === miss.q));
        store.set('errors', [{ ...miss, at: Date.now() }, ...errors].slice(0, 40));
    },
    next() {
        if (this.i + 1 >= this.total) {
            this.done = true;
            const best = store.get('best', {});
            best[this.quiz.id] = Math.max(best[this.quiz.id] || 0, this.right);
            store.set('best', best);
            Alpine.store('progress').best = best;
        } else {
            this.i++;
            this.prepare();
        }
        window.scrollTo(0, 0);
    },
    restart() {
        Object.assign(this, { i: 0, right: 0, misses: [], done: false });
        this.prepare();
    },
    get verdict() {
        const pct = this.right / this.total;
        if (pct === 1) return 'Perfecto, lo dominas.';
        if (pct >= 0.67) return 'Muy bien. Repasa los que fallaste.';
        return 'Vas por buen camino. Vuelve a leer la explicación y repite.';
    },
}));

/* ---------- tarjetas: "Otra vez" la manda al final, "Me la sé" la saca de la ronda ---------- */
Alpine.data('flashcards', (decks) => ({
    decks,
    deck: decks[0]?.id,
    queue: [],
    flip: false,
    known: 0,

    init() {
        this.reset();
    },
    get current() {
        return this.decks.find((d) => d.id === this.deck);
    },
    get card() {
        return this.current?.cards[this.queue[0]];
    },
    reset() {
        this.queue = this.current ? this.current.cards.map((_, i) => i) : [];
        this.known = 0;
        this.flip = false;
    },
    choose(id) {
        this.deck = id;
        this.reset();
    },
    again() {
        this.queue = [...this.queue.slice(1), this.queue[0]];
        this.flip = false;
    },
    know() {
        this.queue = this.queue.slice(1);
        this.known++;
        this.flip = false;
    },
}));

/* ---------- errores guardados ---------- */
Alpine.data('mistakes', () => ({
    list: store.get('errors', []),
    clear() {
        store.set('errors', []);
        this.list = [];
    },
}));

window.Alpine = Alpine;
Alpine.store('prefs').apply();
Alpine.start();
