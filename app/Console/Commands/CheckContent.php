<?php

namespace App\Console\Commands;

use App\Support\Content;
use Illuminate\Console\Command;
use Illuminate\Http\Client\Pool;
use Illuminate\Support\Facades\Http;

/**
 * Revisa que el contenido de content/ esté bien escrito antes de publicarlo.
 *
 *   php artisan content:check            revisa estructura, quizzes y referencias
 *   php artisan content:check --online   además abre cada enlace y video (más lento)
 */
class CheckContent extends Command
{
    protected $signature = 'content:check {--online : Comprueba también enlaces externos y que los videos se puedan incrustar}';

    protected $description = 'Valida los JSON de content/ (secciones, quizzes, enlaces y videos)';

    private array $errors = [];

    public function handle(Content $content): int
    {
        $quizzes = $content->quizzes();
        $links = [];
        $videos = [];
        $sections = 0;

        $pages = [];
        foreach ($content->richSections() as $r) {
            $where = "libro-{$r['book']}/".strtolower($r['section']).'.json';
            if (! $content->section($r['book'], $r['section'])) {
                $this->fail_($where, "la sección {$r['section']} no existe en el temario del libro {$r['book']}");
            }
            if (($r['data']['book'] ?? null) !== $r['book'] || strtoupper($r['data']['section'] ?? '') !== $r['section']) {
                $this->fail_($where, '"book" y "section" no coinciden con la ruta del archivo');
            }
            $pages[$where] = $r['data'];
        }
        foreach ($content->basics() as $slug => $b) {
            foreach (['slug', 'icon', 'title', 'summary'] as $f) {
                if (empty($b[$f])) {
                    $this->fail_("basicos/$slug.json", "falta \"$f\"");
                }
            }
            $pages["basicos/$slug.json"] = $b;
        }

        foreach ($pages as $where => $data) {
            $sections++;
            if (empty($data['title'])) {
                $this->fail_($where, 'falta "title"');
            }

            foreach ($data['blocks'] ?? [] as $i => $b) {
                $at = "$where › bloque ".($i + 1)." ({$b['type']})";
                match ($b['type']) {
                    'grammar' => empty($b['title']) ? $this->fail_($at, 'falta "title"') : null,
                    'vocabulary' => $this->requireList($at, $b, 'words', ['en', 'es']),
                    'phrasal_verbs' => $this->requireList($at, $b, 'items', ['verb', 'es', 'meaning', 'example']),
                    'speaking' => empty($b['items']) && empty($b['dialog']) ? $this->fail_($at, 'necesita "items" o "dialog"') : null,
                    'quiz' => isset($quizzes[$b['quiz'] ?? '']) ? null : $this->fail_($at, "el quiz \"{$b['quiz']}\" no existe en content/quizzes"),
                    'videos' => $this->requireList($at, $b, 'items', ['youtube', 'title', 'channel']),
                    'links' => $this->requireList($at, $b, 'items', ['title', 'url']),
                    'video' => empty($b['src']) ? $this->fail_($at, 'falta "src"') : null,
                    'animation' => empty($b['steps']) ? $this->fail_($at, 'falta "steps"') : null,
                    'related' => collect($b['items'] ?? [])->each(fn ($r) => $content->section($r[0], $r[1]) ? null : $this->fail_($at, "la sección {$r[0]}-{$r[1]} no existe")) && false ?: null,
                    'diagram' => view()->exists('diagrams.'.($b['svg'] ?? '')) ? null : $this->fail_($at, "no existe el dibujo resources/views/diagrams/{$b['svg']}.blade.php"),
                    default => $this->fail_($at, "tipo de bloque desconocido \"{$b['type']}\""),
                };
                foreach ($b['type'] === 'links' ? $b['items'] : [] as $l) {
                    $links[$l['url']] = $at;
                }
                foreach ($b['type'] === 'videos' ? $b['items'] : [] as $v) {
                    $videos[$v['youtube']] = $at;
                }
            }
        }

        foreach ($quizzes as $id => $q) {
            $at = "quizzes/$id.json";
            if (empty($q['questions'])) {
                $this->fail_($at, 'no tiene preguntas');
            }
            foreach ($q['questions'] ?? [] as $n => $question) {
                $qa = "$at › pregunta ".($n + 1);
                match ($question['type'] ?? null) {
                    'choice', 'function' => isset($question['options'][$question['answer'] ?? -1]) ? null : $this->fail_($qa, '"answer" no apunta a una opción'),
                    'order' => explode(' ', $question['answer'] ?? '') == ($question['words'] ?? []) || collect(explode(' ', $question['answer']))->sort()->values() == collect($question['words'])->sort()->values()
                        ? null : $this->fail_($qa, 'las palabras no forman la respuesta'),
                    'input' => str_contains($question['prompt'] ?? '', '___') ? null : $this->fail_($qa, 'falta el espacio ___ en "prompt"'),
                    default => $this->fail_($qa, 'tipo desconocido (usa choice, function, order o input)'),
                };
                if (empty($question['why'])) {
                    $this->fail_($qa, 'falta "why" (la explicación)');
                }
            }
        }

        if ($this->option('online')) {
            $this->checkOnline($links, $videos);
        }

        $this->newLine();
        $this->line(sprintf('%d páginas · %d quizzes · %d enlaces · %d videos', $sections, count($quizzes), count($links), count($videos)));
        if ($this->errors) {
            $this->error(count($this->errors).' problema(s):');
            foreach ($this->errors as $e) {
                $this->line("  • $e");
            }

            return self::FAILURE;
        }
        $this->info('Todo bien ✓');

        return self::SUCCESS;
    }

    private function requireList(string $at, array $b, string $key, array $fields): void
    {
        if (empty($b[$key]) || ! is_array($b[$key])) {
            $this->fail_($at, "falta la lista \"$key\"");

            return;
        }
        foreach ($b[$key] as $i => $item) {
            foreach ($fields as $f) {
                if (! isset($item[$f]) || $item[$f] === '') {
                    $this->fail_($at, "elemento ".($i + 1)." sin \"$f\"");
                }
            }
        }
    }

    private function checkOnline(array $links, array $videos): void
    {
        $this->info('Comprobando '.count($links).' enlaces y '.count($videos).' videos…');
        foreach (array_chunk(array_keys($links), 8) as $chunk) {
            $responses = Http::pool(fn (Pool $pool) => array_map(
                fn ($url) => $pool->as($url)->withHeaders(['User-Agent' => 'Mozilla/5.0'])->withoutRedirecting()->timeout(15)->get($url),
                $chunk
            ));
            foreach ($responses as $url => $res) {
                $status = $res instanceof \Throwable ? 'sin respuesta' : $res->status();
                if ($status !== 200) {
                    // Segundo intento, uno por uno: algunos sitios cortan muchas peticiones seguidas.
                    try {
                        $status = Http::withHeaders(['User-Agent' => 'Mozilla/5.0'])->withoutRedirecting()->timeout(20)->get($url)->status();
                    } catch (\Throwable) {
                        $status = 'sin respuesta';
                    }
                }
                if ($status !== 200) {
                    $this->fail_($links[$url], "enlace roto o redirigido ($status): $url");
                }
            }
        }
        foreach (array_chunk(array_keys($videos), 15) as $chunk) {
            $responses = Http::pool(fn (Pool $pool) => array_map(
                fn ($id) => $pool->as($id)->timeout(15)->get('https://www.youtube.com/oembed', ['url' => "https://www.youtube.com/watch?v=$id", 'format' => 'json']),
                $chunk
            ));
            foreach ($responses as $id => $res) {
                $status = $res instanceof \Throwable ? 'sin respuesta' : $res->status();
                if ($status !== 200) {
                    $why = $status === 401 ? 'no se puede incrustar' : 'no existe';
                    $this->fail_($videos[$id], "video $id $why ($status)");
                }
            }
        }
    }

    private function fail_(string $where, string $message): void
    {
        $this->errors[] = "$where: $message";
    }
}
