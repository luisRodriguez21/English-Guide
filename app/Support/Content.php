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
                'why' => Inline::toHtml($q['why']),
            ])->all(),
        ];
    }

    /* ---------------- tarjetas (flashcards) ---------------- */

    /** Un mazo por cada bloque de phrasal verbs del contenido propio. */
    public function decks(): array
    {
        $decks = [];
        foreach ($this->richSections() as $r) {
            foreach ($r['data']['blocks'] as $block) {
                if ($block['type'] !== 'phrasal_verbs') {
                    continue;
                }
                $decks[] = [
                    'id' => $r['book'].'-'.strtolower($r['section']),
                    'label' => 'Lección '.(int) $r['section'],
                    'where' => 'Libro '.$r['book'].' · '.$r['section'],
                    'cards' => collect($block['items'])->map(fn ($p) => [
                        'front' => $p['verb'],
                        'es' => $p['es'],
                        'meaning' => $p['meaning'],
                        'forms' => implode(' · ', [$p['forms']['past'], $p['forms']['participle'], $p['forms']['ing']]),
                        'example' => Inline::plain($p['example']),
                    ])->all(),
                ];
            }
        }

        return $decks;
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
