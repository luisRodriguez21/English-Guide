<?php

namespace App\Support;

use RuntimeException;

/**
 * Lee el contenido de English Guide desde content/ (JSON en el repo, sin base de datos).
 *
 *   content/temario.json                 temario de los 3 libros (fase 1)
 *   content/libros.json                  nivel y resumen de cada libro
 *   content/secciones/libro-N/8a.json    contenido propio de una sección (bloques)
 *   content/quizzes/{id}.json            quizzes por tema o mixtos
 *   content/sinonimos.json               español → inglés para el buscador
 */
class Content
{
    private string $root;

    private array $cache = [];

    public function __construct(?string $root = null)
    {
        $this->root = $root ?? base_path('content');
    }

    /* ---------------- libros y secciones ---------------- */

    /** @return array<int, array> libros normalizados, indexados por número (1, 2, 3) */
    public function books(): array
    {
        return $this->cache['books'] ??= $this->loadBooks();
    }

    public function book(int $n): ?array
    {
        return $this->books()[$n] ?? null;
    }

    /** @return array{book: array, lesson: array, section: array, other: ?array, rich: ?array}|null */
    public function section(int $n, string $id): ?array
    {
        $book = $this->book($n);
        if (! $book) {
            return null;
        }
        $id = strtoupper($id);
        foreach ($book['lessons'] as $lesson) {
            if ($lesson['checkpoint']) {
                continue;
            }
            foreach ($lesson['sections'] as $section) {
                if ($section['id'] === $id) {
                    $other = collect($lesson['sections'])->firstWhere(fn ($s) => $s['id'] !== $id);

                    return compact('book', 'lesson', 'section', 'other') + ['rich' => $this->rich($n, $id)];
                }
            }
        }

        return null;
    }

    /** Contenido propio de una sección (bloques), o null si todavía no existe. */
    public function rich(int $n, string $id): ?array
    {
        $key = "rich.$n.$id";
        if (! array_key_exists($key, $this->cache)) {
            $path = "secciones/libro-$n/".strtolower($id).'.json';
            $this->cache[$key] = $this->exists($path) ? $this->json($path) : null;
        }

        return $this->cache[$key];
    }

    /** @return array<int, array{book:int, section:string, data:array}> todas las secciones con contenido propio */
    public function richSections(): array
    {
        return $this->cache['richSections'] ??= collect(glob($this->root.'/secciones/libro-*/*.json'))
            ->map(function ($file) {
                preg_match('#libro-(\d)/(\w+)\.json$#', $file, $m);

                return ['book' => (int) $m[1], 'section' => strtoupper($m[2]), 'data' => $this->rich((int) $m[1], $m[2])];
            })
            ->sortBy(fn ($r) => sprintf('%d-%03d%s', $r['book'], (int) $r['section'], substr($r['section'], -1)))
            ->values()->all();
    }

    public function sectionTitle(array $section, ?array $rich = null): string
    {
        if ($rich) {
            return $rich['title'];
        }
        $first = trim(preg_split('/[;,]/', $section['vocabulary'][0] ?? '')[0] ?? '');

        return $first !== '' ? $first : ($section['grammar'][0] ?? $section['id']);
    }

    public static function sectionUrl(int $n, string $id): string
    {
        return route('section', ['book' => $n, 'section' => strtolower($id)]);
    }

    /** Enlace al diccionario Cambridge inglés–español para una palabra o expresión corta. */
    public static function dictionaryUrl(string $word): string
    {
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(preg_replace('/\s*\(.*?\)/', '', $word))), '-');

        return 'https://dictionary.cambridge.org/dictionary/english-spanish/'.$slug;
    }

    /** Nombre corto del sitio de un enlace externo, para la etiqueta. */
    public static function sourceName(string $url): string
    {
        $host = parse_url($url, PHP_URL_HOST) ?? '';

        return match (true) {
            str_contains($host, 'cambridge.org') => 'Cambridge',
            str_contains($host, 'englisch-hilfen.de') => 'Englisch-hilfen',
            str_contains($host, 'youtube.com') => 'YouTube',
            str_contains($host, 'britishcouncil.org') => 'British Council',
            default => preg_replace('/^www\./', '', $host),
        };
    }

    /** Checkpoint de un libro: lecciones que repasa y su quiz mixto (si existe). */
    public function checkpoint(int $n): ?array
    {
        $book = $this->book($n);
        $cp = $book ? collect($book['lessons'])->firstWhere('checkpoint', true) : null;
        if (! $cp) {
            return null;
        }
        $lessons = collect($book['lessons'])->filter(fn ($l) => ! $l['checkpoint'] && $l['number'] <= $cp['after'])->values()->all();

        return ['book' => $book, 'after' => $cp['after'], 'lessons' => $lessons, 'quiz' => $this->quiz("checkpoint-$n")];
    }

    /* ---------------- lo básico (temas generales) ---------------- */

    /** @return array<string, array> temas de content/basicos, ordenados por "order" */
    public function basics(): array
    {
        if (isset($this->cache['basics'])) {
            return $this->cache['basics'];
        }
        $all = [];
        foreach (glob($this->root.'/basicos/*.json') as $file) {
            $b = $this->json('basicos/'.basename($file));
            $all[$b['slug']] = $b;
        }
        uasort($all, fn ($a, $b) => ($a['order'] ?? 99) <=> ($b['order'] ?? 99));

        return $this->cache['basics'] = $all;
    }

    public function basic(string $slug): ?array
    {
        return $this->basics()[$slug] ?? null;
    }

    /* ---------------- quizzes ---------------- */

    /** @return array<string, array> todos los quizzes, ya resueltos (los mixtos traen sus preguntas) */
    public function quizzes(): array
    {
        if (isset($this->cache['quizzes'])) {
            return $this->cache['quizzes'];
        }
        $all = [];
        foreach (glob($this->root.'/quizzes/*.json') as $file) {
            $q = $this->json('quizzes/'.basename($file));
            $all[$q['id']] = $q;
        }
        foreach ($all as $id => $q) {
            if (isset($q['mixed_from'])) {
                $all[$id]['questions'] = collect($q['mixed_from'])
                    ->flatMap(fn ($src) => collect($src['questions'])->map(fn ($i) => $all[$src['quiz']]['questions'][$i]))
                    ->all();
            }
            $all[$id]['where'] = $q['label'] ?? 'Libro '.$q['book'].' · '.$q['section'];
            $all[$id]['kind'] = isset($q['mixed_from']) ? (str_starts_with($id, 'checkpoint') ? 'checkpoint' : 'mix') : 'topic';
        }
        // Por tema primero (en orden de libro y sección), luego los mixtos.
        uasort($all, fn ($a, $b) => [isset($a['mixed_from']), $a['book'], (int) ($a['section'] ?? 0)] <=> [isset($b['mixed_from']), $b['book'], (int) ($b['section'] ?? 0)]);

        return $this->cache['quizzes'] = $all;
    }

    public function quiz(string $id): ?array
    {
        return $this->quizzes()[$id] ?? null;
    }

    /** Quiz listo para el navegador: marcado convertido a HTML seguro. */
    public function quizForClient(array $quiz): array
    {
        return [
            'id' => $quiz['id'],
            'title' => $quiz['title'],
            'where' => $quiz['where'],
            'questions' => collect($quiz['questions'])->map(fn ($q) => [
                'type' => $q['type'],
                'prompt' => Inline::toHtml($q['prompt']),
                'plain' => Inline::plain($q['prompt']),
                'options' => $q['options'] ?? null,
                'words' => $q['words'] ?? null,
                'answer' => $q['answer'],
                'accept' => $q['accept'] ?? null,
                'why' => Inline::toHtml($q['why']),
            ])->all(),
        ];
    }

    /* ---------------- tarjetas (flashcards) ---------------- */

    /**
     * Mazos de tarjetas: uno por lección con el vocabulario (Libro 1) y uno por bloque de phrasal verbs.
     * Cada tarjeta: front (inglés), img opcional, es, y extras opcionales (meaning, forms, example).
     */
    public function decks(): array
    {
        $decks = [];
        foreach ($this->richSections() as $r) {
            $lesson = (int) $r['section'];
            foreach ($r['data']['blocks'] as $block) {
                if ($block['type'] === 'phrasal_verbs') {
                    $decks[$r['book'].'-pv-'.strtolower($r['section'])] = [
                        'id' => $r['book'].'-pv-'.strtolower($r['section']),
                        'book' => $r['book'],
                        'label' => 'Expresiones · '.$r['section'],
                        'kind' => 'Phrasal verb',
                        'cards' => collect($block['items'])->map(fn ($p) => [
                            'front' => $p['verb'],
                            'es' => $p['es'],
                            'meaning' => $p['meaning'],
                            'forms' => isset($p['forms']) ? implode(' · ', [$p['forms']['past'], $p['forms']['participle'], $p['forms']['ing']]) : null,
                            'example' => Inline::plain($p['example']),
                        ])->all(),
                    ];
                }
                if ($block['type'] === 'vocabulary') {
                    $id = $r['book'].'-voc-'.strtolower($r['section']);
                    $decks[$id] ??= ['id' => $id, 'book' => $r['book'], 'label' => 'Vocabulario · '.$r['section'], 'kind' => 'Vocabulario', 'cards' => []];
                    foreach ($block['words'] as $w) {
                        $decks[$id]['cards'][] = ['front' => $w['en'], 'img' => $w['img'] ?? null, 'es' => $w['es']];
                    }
                }
            }
        }

        return collect($decks)->sortBy(fn ($d) => sprintf('%d-%s-%03d', $d['book'], $d['kind'], (int) preg_replace('/\D/', '', $d['label'])))->values()->all();
    }

    /* ---------------- práctica: escucha, pronunciación y dictado ---------------- */

    /**
     * Mazos de palabras para "Quiz de escucha" y "Pronunciación": cada tema de Lo básico (vocabulario)
     * y cada sección de los libros. Cada tarjeta: en (lo que se ve), say (lo que se oye), es, img.
     */
    public function wordDecks(): array
    {
        if (isset($this->cache['wordDecks'])) {
            return $this->cache['wordDecks'];
        }
        $decks = [];
        $card = function (array $w) {
            $en = Inline::plain($w['en']);
            $say = $w['say'] ?? trim(preg_replace('/\s*\(.*?\)|\s*→.*$/u', '', $en));

            return ['en' => $en, 'say' => $say, 'es' => $w['es'], 'img' => $w['img'] ?? null];
        };
        foreach ($this->basics() as $slug => $b) {
            if (($b['group'] ?? '') !== 'vocabulario') {
                continue;
            }
            $cards = [];
            foreach ($b['blocks'] as $block) {
                foreach ($block['type'] === 'vocabulary' ? $block['words'] : [] as $w) {
                    $cards[] = $card($w);
                }
            }
            if (count($cards) >= 4) {
                $decks[] = ['id' => 'b-'.$slug, 'group' => 'Lo básico', 'label' => $b['icon'].' '.$b['title'], 'cards' => $cards];
            }
        }
        foreach ($this->richSections() as $r) {
            $cards = [];
            foreach ($r['data']['blocks'] as $block) {
                foreach ($block['type'] === 'vocabulary' ? $block['words'] : [] as $w) {
                    $cards[] = $card($w);
                }
                foreach ($block['type'] === 'phrasal_verbs' ? $block['items'] : [] as $p) {
                    $cards[] = ['en' => $p['verb'], 'say' => $p['verb'], 'es' => $p['es'], 'img' => null];
                }
            }
            if (count($cards) >= 4) {
                $decks[] = ['id' => $r['book'].'-'.strtolower($r['section']), 'group' => 'Libro '.$r['book'], 'label' => $r['section'].' · '.$r['data']['title'], 'cards' => $cards];
            }
        }

        return $this->cache['wordDecks'] = $decks;
    }

    /** Frases cortas para el dictado, tomadas de los ejemplos y diálogos de cada sección. */
    public function dictationSentences(): array
    {
        if (isset($this->cache['dictation'])) {
            return $this->cache['dictation'];
        }
        $out = [];
        $add = function (string $en, ?string $es, int $book, string $section) use (&$out) {
            $text = trim(preg_replace('/\s+/', ' ', Inline::plain($en)));
            $words = str_word_count(preg_replace("/[^A-Za-z' ]/", ' ', $text));
            if ($words < 3 || $words > 12 || preg_match('/___|…|\.\.\.|\/|\(|=|—|\d{3,}|\b\w+-\w+-\w+|\b[A-Z]-[A-Z]\b/u', $text) || preg_match('/~~/', $en)) {
                return;
            }
            $out[] = ['text' => $text, 'es' => $es ? Inline::plain($es) : null, 'book' => $book, 'where' => "Libro $book · $section", 'href' => self::sectionUrl($book, $section)];
        };
        foreach ($this->richSections() as $r) {
            foreach ($r['data']['blocks'] as $block) {
                foreach ($block['examples'] ?? [] as $ex) {
                    $add($ex['en'], $ex['es'] ?? null, $r['book'], $r['section']);
                }
                foreach ($block['dialog'] ?? [] as $line) {
                    $add($line['en'], $line['es'] ?? null, $r['book'], $r['section']);
                }
            }
        }
        // Sin repetidas
        $seen = [];
        $out = array_values(array_filter($out, function ($s) use (&$seen) {
            $k = strtolower($s['text']);
            if (isset($seen[$k])) {
                return false;
            }

            return $seen[$k] = true;
        }));

        return $this->cache['dictation'] = $out;
    }

    /* ---------------- buscador ---------------- */

    /** Índice plano para el buscador del navegador. Se genera desde el JSON en cada despliegue. */
    public function searchIndex(): array
    {
        $index = [];
        $add = function (string $type, string $text, int $n, string $id, ?string $href = null, ?string $extra = null) use (&$index) {
            $index[] = ['type' => $type, 'text' => $text, 'extra' => $extra, 'book' => $n, 'section' => $id, 'href' => $href ?? self::sectionUrl($n, $id)];
        };

        foreach ($this->books() as $n => $book) {
            foreach ($book['lessons'] as $lesson) {
                foreach ($lesson['sections'] as $s) {
                    foreach ($s['grammar'] as $t) {
                        $add('Gramática', $t, $n, $s['id']);
                    }
                    foreach ($s['vocabulary'] as $t) {
                        $add('Vocabulario', $t, $n, $s['id']);
                    }
                    foreach ($s['speaking'] as $t) {
                        $add('Speaking', $t, $n, $s['id']);
                    }
                }
            }
        }

        foreach ($this->richSections() as $r) {
            foreach ($r['data']['blocks'] as $block) {
                match ($block['type']) {
                    'phrasal_verbs' => collect($block['items'])->each(fn ($p) => $add('Phrasal verb', $p['verb'].' — '.$p['es'], $r['book'], $r['section'], null, $p['meaning'])),
                    'vocabulary' => collect($block['words'])->each(fn ($w) => $add('Vocabulario', $w['en'].' — '.$w['es'], $r['book'], $r['section'], null, $block['title'])),
                    'grammar' => $add('Gramática', $block['title'], $r['book'], $r['section'], null, Inline::plain($block['explain'] ?? '')),
                    default => null,
                };
            }
        }

        foreach ($this->basics() as $slug => $basic) {
            $href = route('basic', $slug);
            $index[] = ['type' => 'Lo básico', 'text' => $basic['title'], 'extra' => $basic['summary'] ?? null, 'book' => 0, 'section' => 'Básico', 'href' => $href];
            foreach ($basic['blocks'] as $block) {
                foreach ($block['type'] === 'vocabulary' ? $block['words'] : [] as $w) {
                    $index[] = ['type' => 'Lo básico', 'text' => Inline::plain($w['en']).' — '.$w['es'], 'extra' => $basic['title'], 'book' => 0, 'section' => 'Básico', 'href' => $href];
                }
            }
        }

        foreach ($this->quizzes() as $q) {
            if (isset($q['section'])) {
                $add('Quiz', $q['title'], $q['book'], $q['section'], route('quiz', $q['id']), count($q['questions']).' preguntas');
            }
        }

        return $index;
    }

    public function synonyms(): array
    {
        return $this->cache['syn'] ??= $this->json('sinonimos.json');
    }

    /* ---------------- interno ---------------- */

    private function loadBooks(): array
    {
        $temario = $this->json('temario.json');
        $meta = $this->json('libros.json');
        $books = [];

        foreach ($temario['books'] as $b) {
            $n = (int) substr($b['id'], -1);
            $lessons = [];
            foreach ($b['lessons'] as $l) {
                if (($l['type'] ?? null) === 'checkpoint') {
                    $lessons[] = ['checkpoint' => true, 'after' => $l['after_lesson'], 'label' => $l['label'], 'sections' => []];

                    continue;
                }
                $lessons[] = [
                    'checkpoint' => false,
                    'number' => $l['number'],
                    'sections' => array_map(fn ($s) => $this->normalizeSection($s), $l['sections']),
                ];
            }
            $books[$n] = [
                'n' => $n,
                'id' => $b['id'],
                'title' => $b['title'],
                'level' => $meta[$n]['level'] ?? '',
                'summary' => $meta[$n]['summary'] ?? $b['description'],
                'color' => $meta[$n]['color'] ?? null,
                'lessons' => $lessons,
                'sectionCount' => collect($lessons)->sum(fn ($l) => count($l['sections'])),
            ];
        }

        return $books;
    }

    /** Une el formato de los 3 libros: speaking / speaking_listening, y aplica las correcciones de "reorganizado". */
    private function normalizeSection(array $s): array
    {
        $fixed = $s['reorganizado'] ?? [];
        $clean = fn (array $items) => array_values(array_filter($items, fn ($t) => ! str_starts_with(trim($t), '(')));

        return [
            'id' => $s['id'],
            'letter' => $s['section'] ?? substr($s['id'], -1),
            'vocabulary' => $clean($fixed['vocabulary'] ?? $s['vocabulary'] ?? []),
            'grammar' => $clean($fixed['grammar'] ?? $s['grammar'] ?? []),
            'speaking' => $clean($fixed['speaking'] ?? $s['speaking'] ?? $s['speaking_listening'] ?? []),
            'listening' => $clean($fixed['listening'] ?? $s['listening'] ?? []),
            'notes' => $s['notes'] ?? [],
            'needs_review' => (bool) ($s['needs_review'] ?? false),
        ];
    }

    private function exists(string $path): bool
    {
        return is_file($this->root.'/'.$path);
    }

    private function json(string $path): array
    {
        $raw = @file_get_contents($this->root.'/'.$path);
        if ($raw === false) {
            throw new RuntimeException("No se encontró content/$path");
        }

        return json_decode($raw, true, flags: JSON_THROW_ON_ERROR);
    }
}
