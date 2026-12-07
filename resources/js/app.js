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
    say(text, rate = 0.85) {
        if (!text) return;
        if (!this.ok) return this.warn('Tu navegador no puede leer en voz alta. Prueba con Chrome o Safari.');
        const synth = window.speechSynthesis;
        if (!this.voice) this.pickVoice();
        if (synth.speaking || synth.pending) synth.cancel();
        if (synth.paused) synth.resume();
        const u = new SpeechSynthesisUtterance(this.clean(text));
        u.lang = this.voice?.lang || 'en-US';
        if (this.voice) u.voice = this.voice;
        u.rate = rate;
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
        // De dónde viene la pregunta (en "Repasar mis errores" cada una trae su quiz original).
        const src = this.q.src || { quiz: this.quiz.id, where: this.quiz.where };
        const key = (e) => e.quiz === src.quiz && e.q === this.q.plain;
        if (ok) {
            this.right++;
            if (this.quiz.review) store.set('errors', store.get('errors', []).filter((e) => !key(e)));
            return;
        }
        const miss = { q: this.q.plain, ans: this.correctText, why: this.q.why, where: src.where, quiz: src.quiz, item: { ...this.q, src } };
        this.misses.push(miss);
        const errors = store.get('errors', []).filter((e) => !key(e));
        store.set('errors', [{ ...miss, at: Date.now() }, ...errors].slice(0, 60));
    },
    remaining() {
        return store.get('errors', []).filter((e) => e.item).length;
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

/* ---------- repasar mis errores: un quiz con las preguntas que fallaste ---------- */
window.errorQuiz = () => {
    const items = store.get('errors', []).filter((e) => e.item).map((e) => e.item);
    return { id: 'errores', title: 'Repasar mis errores', where: 'Tus errores', review: true, questions: shuffle(items).slice(0, 10) };
};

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

/* ---------- práctica: dictado, escucha y pronunciación ---------- */
const CONTRACTIONS = { "i'm": 'i am', "you're": 'you are', "he's": 'he is', "she's": 'she is', "it's": 'it is', "we're": 'we are', "they're": 'they are', "i've": 'i have', "you've": 'you have', "we've": 'we have', "they've": 'they have', "i'll": 'i will', "you'll": 'you will', "she'll": 'she will', "he'll": 'he will', "we'll": 'we will', "they'll": 'they will', "i'd": 'i would', "don't": 'do not', "doesn't": 'does not', "didn't": 'did not', "isn't": 'is not', "aren't": 'are not', "wasn't": 'was not', "weren't": 'were not', "can't": 'can not', "cannot": 'can not', "won't": 'will not', "haven't": 'have not', "hasn't": 'has not', "shouldn't": 'should not', "couldn't": 'could not', "wouldn't": 'would not', "what's": 'what is', "where's": 'where is', "that's": 'that is', "there's": 'there is', "let's": 'let us' };
// Palabras normalizadas: minúsculas, sin acentos ni signos, contracciones abiertas.
const words = (t) => norm(t).replace(/[’`]/g, "'").replace(/[^a-z0-9' ]+/g, ' ').split(/\s+/).filter(Boolean).flatMap((w) => (CONTRACTIONS[w] || w).split(' '));
const lev = (a, b) => {
    const d = Array.from({ length: a.length + 1 }, (_, i) => [i]);
    for (let j = 1; j <= b.length; j++) d[0][j] = j;
    for (let i = 1; i <= a.length; i++) for (let j = 1; j <= b.length; j++) d[i][j] = Math.min(d[i - 1][j] + 1, d[i][j - 1] + 1, d[i - 1][j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1));
    return d[a.length][b.length];
};
const similar = (a, b) => (a || b ? 1 - lev(a, b) / Math.max(a.length, b.length) : 1);

// Compara la frase escrita con la correcta palabra por palabra (LCS) y marca qué faltó.
const diffWords = (target, typed) => {
    const t = words(target), u = words(typed);
    const L = Array.from({ length: t.length + 1 }, () => new Array(u.length + 1).fill(0));
    for (let i = t.length - 1; i >= 0; i--) for (let j = u.length - 1; j >= 0; j--) L[i][j] = t[i] === u[j] ? L[i + 1][j + 1] + 1 : Math.max(L[i + 1][j], L[i][j + 1]);
    const marks = [];
    let i = 0, j = 0;
    while (i < t.length) {
        if (j < u.length && t[i] === u[j]) { marks.push({ w: t[i], ok: true }); i++; j++; }
        else if (j < u.length && L[i][j + 1] >= L[i + 1][j]) j++;
        else { marks.push({ w: t[i], ok: false }); i++; }
    }
    return { marks, score: t.length ? L[0][0] / Math.max(t.length, u.length) : 0 };
};

const pick = (deckId, decks) => decks.find((d) => d.id === deckId) || decks[0];
const fromUrl = (key) => new URLSearchParams(location.search).get(key);

Alpine.data('dictation', (sentences, books) => ({
    book: String(fromUrl('libro') || store.get('dictation-book', Alpine.store('progress').last?.n || 1)),
    round: [],
    i: 0,
    typed: '',
    result: null, // { verdict, marks, score }
    right: 0,
    done: false,
    init() {
        this.newRound();
        this.$watch('book', (v) => { store.set('dictation-book', v); this.newRound(); });
    },
    newRound() {
        this.round = shuffle(sentences.filter((s) => String(s.book) === this.book)).slice(0, 8);
        Object.assign(this, { i: 0, typed: '', result: null, right: 0, done: false });
        this.$nextTick(() => this.$refs.input?.focus({ preventScroll: true }));
    },
    get s() { return this.round[this.i]; },
    play(slow) { Alpine.store('speech').say(this.s.text, slow ? 0.6 : 0.85); },
    check() {
        if (!this.typed.trim() || this.result) return;
        const { marks, score } = diffWords(this.s.text, this.typed);
        const verdict = score === 1 ? 'perfect' : score >= 0.7 ? 'almost' : 'again';
        if (verdict === 'perfect') this.right++;
        this.result = { verdict, marks, score };
    },
    next() {
        if (this.i + 1 >= this.round.length) { this.done = true; return; }
        this.i++;
        Object.assign(this, { typed: '', result: null });
        this.$nextTick(() => { this.$refs.input?.focus({ preventScroll: true }); this.play(); });
    },
}));

Alpine.data('listening', (decks) => ({
    decks,
    deck: fromUrl('mazo') || store.get('listening-deck', decks[0]?.id),
    round: [],
    i: 0,
    options: [],
    picked: null,
    right: 0,
    done: false,
    init() {
        this.newRound();
        this.$watch('deck', (v) => { store.set('listening-deck', v); this.newRound(); });
    },
    get current() { return pick(this.deck, this.decks); },
    get card() { return this.round[this.i]; },
    newRound() {
        this.round = shuffle(this.current.cards).slice(0, 10);
        Object.assign(this, { i: 0, right: 0, done: false });
        this.prepare();
    },
    prepare() {
        this.picked = null;
        const others = shuffle(this.current.cards.filter((c) => c.en !== this.card.en)).slice(0, 3);
        this.options = shuffle([this.card, ...others]);
    },
    play(slow) { Alpine.store('speech').say(this.card.say, slow ? 0.6 : 0.85); },
    choose(o) {
        if (this.picked) return;
        this.picked = o;
        if (o.en === this.card.en) this.right++;
    },
    next() {
        if (this.i + 1 >= this.round.length) { this.done = true; return; }
        this.i++;
        this.prepare();
        this.$nextTick(() => this.play());
    },
}));

Alpine.data('speaking', (decks) => ({
    decks,
    deck: fromUrl('mazo') || store.get('speaking-deck', decks[0]?.id),
    supported: !!(window.SpeechRecognition || window.webkitSpeechRecognition),
    i: 0,
    order: [],
    listening: false,
    result: null, // { verdict: perfect|almost|again|silent, heard }
    streak: 0,
    rec: null,
    init() {
        this.newRound();
        this.$watch('deck', (v) => { store.set('speaking-deck', v); this.newRound(); });
    },
    get current() { return pick(this.deck, this.decks); },
    get card() { return this.current.cards[this.order[this.i]]; },
    newRound() {
        this.order = shuffle(this.current.cards.map((_, k) => k));
        Object.assign(this, { i: 0, result: null, streak: 0 });
    },
    next() {
        this.i = (this.i + 1) % this.order.length;
        this.result = null;
    },
    listen() { Alpine.store('speech').say(this.card.say); },
    start() {
        if (!this.supported || this.listening) return;
        const R = window.SpeechRecognition || window.webkitSpeechRecognition;
        const rec = new R();
        rec.lang = 'en-US';
        rec.interimResults = false;
        rec.maxAlternatives = 5;
        this.rec = rec;
        this.result = null;
        this.listening = true;
        let got = false;
        rec.onresult = (e) => {
            got = true;
            const alts = [...e.results[0]].map((a) => a.transcript);
            this.grade(alts);
        };
        rec.onerror = (e) => {
            if (e.error === 'not-allowed' || e.error === 'service-not-allowed') Alpine.store('speech').warn('Permite el micrófono para practicar. En el celular: Ajustes del navegador → Micrófono.');
        };
        rec.onend = () => {
            this.listening = false;
            if (!got && !this.result) this.result = { verdict: 'silent', heard: '' };
        };
        try { rec.start(); } catch (e) { this.listening = false; }
    },
    stop() { this.rec?.stop(); },
    grade(alts) {
        const target = words(this.card.say).join(' ');
        const accept = [target];
        if (this.card.img && /^[0-9,]+(st|nd|rd|th)?$/i.test(this.card.img)) accept.push(words(this.card.img).join(' ').replace(/,/g, ''));
        let best = { score: 0, heard: alts[0] || '' };
        for (const a of alts) {
            const h = words(a).join(' ').replace(/,/g, '');
            for (const t of accept) {
                const sc = h === t || (` ${h} `).includes(` ${t} `) ? 1 : similar(h, t);
                if (sc > best.score) best = { score: sc, heard: a };
            }
        }
        const verdict = best.score === 1 ? 'perfect' : best.score >= 0.7 ? 'almost' : 'again';
        this.streak = verdict === 'perfect' ? this.streak + 1 : 0;
        this.result = { verdict, heard: best.heard };
    },
}));

/* ---------- app instalable (PWA) y uso sin internet ---------- */
let installEvent = null;
window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    installEvent = e;
    Alpine.store('app').canPrompt = true;
});
Alpine.store('app', {
    canPrompt: false,
    standalone: window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true,
    dismissed: store.get('install-dismissed', false),
    online: navigator.onLine,
    caching: null, // { done, total }
    cachedAll: store.get('cached-all', null),
    get ios() {
        return Alpine.store('speech').ios;
    },
    get showInstall() {
        return !this.standalone && !this.dismissed && (this.canPrompt || this.ios);
    },
    async install() {
        if (!installEvent) return;
        installEvent.prompt();
        const { outcome } = await installEvent.userChoice;
        installEvent = null;
        this.canPrompt = false;
        if (outcome === 'accepted') this.dismiss();
    },
    dismiss() {
        this.dismissed = true;
        store.set('install-dismissed', true);
    },
    async cacheAll() {
        const reg = await navigator.serviceWorker?.ready;
        if (!reg?.active) return Alpine.store('speech').warn('Tu navegador no permite guardar la app sin internet.');
        const urls = await (await fetch('/offline-urls.json')).json();
        this.caching = { done: 0, total: urls.length };
        reg.active.postMessage({ type: 'cache-all', urls });
    },
});
window.addEventListener('online', () => (Alpine.store('app').online = true));
window.addEventListener('offline', () => (Alpine.store('app').online = false));
if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname === '127.0.0.1')) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
    navigator.serviceWorker.addEventListener('message', (e) => {
        if (e.data?.type !== 'cache-progress') return;
        const app = Alpine.store('app');
        app.caching = { done: e.data.done, total: e.data.total };
        if (e.data.done >= e.data.total) {
            app.cachedAll = new Date().toISOString().slice(0, 10);
            store.set('cached-all', app.cachedAll);
            setTimeout(() => (app.caching = null), 1500);
        }
    });
}

window.Alpine = Alpine;
Alpine.store('prefs').apply();
Alpine.start();
