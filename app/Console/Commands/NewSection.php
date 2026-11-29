<?php

namespace App\Console\Commands;

use App\Support\Content;
use Illuminate\Console\Command;

/**
 * Crea los archivos base de una sección nueva para que solo haya que llenarlos.
 *
 *   php artisan content:new 2 5a
 */
class NewSection extends Command
{
    protected $signature = 'content:new {book : Número de libro (1, 2, 3…)} {section : Sección, p. ej. 5a}';

    protected $description = 'Crea la plantilla JSON de una sección y su quiz en content/';

    public function handle(Content $content): int
    {
        $book = (int) $this->argument('book');
        $id = strtoupper($this->argument('section'));
        $found = $content->section($book, $id);

        if (! $found) {
            $this->error("La sección $id no existe en el temario del libro $book (content/temario.json).");

            return self::FAILURE;
        }

        $slug = strtolower($id);
        $sectionPath = base_path("content/secciones/libro-$book/$slug.json");
        $quizPath = base_path("content/quizzes/$book-$slug.json");

        if (file_exists($sectionPath)) {
            $this->error("Ya existe content/secciones/libro-$book/$slug.json");

            return self::FAILURE;
        }

        $s = $found['section'];
        $section = [
            'book' => $book,
            'section' => $id,
            'title' => 'TÍTULO EN ESPAÑOL',
            'blocks' => [
                ['type' => 'vocabulary', 'title' => $s['vocabulary'][0] ?? 'Vocabulario', 'words' => [
                    ['en' => 'word', 'es' => 'palabra', 'img' => '🙂'],
                ]],
                ...array_map(fn ($g) => [
                    'type' => 'grammar',
                    'title' => $g,
                    'explain' => 'Explicación corta en español. Usa **negrita**, *cursiva* y ==resaltado==.',
                    'examples' => [['en' => 'Example with the ==key word==.', 'es' => 'Traducción.']],
                    'tip' => 'Un truco para recordarlo.',
                    'common_error' => ['wrong' => '~~incorrecto~~', 'right' => '==correcto=='],
                ], $s['grammar']),
                ['type' => 'videos', 'items' => [
                    ['youtube' => 'ID_DEL_VIDEO', 'title' => 'Título del video', 'channel' => 'Canal', 'duration' => '0:00'],
                ]],
                ['type' => 'quiz', 'quiz' => "$book-$slug"],
                ['type' => 'speaking', 'title' => 'Frases modelo', 'items' => ['I think ==…== because ==…==.']],
                ['type' => 'links', 'items' => [
                    ['title' => 'Explicación y ejercicios', 'url' => 'https://www.englisch-hilfen.de/en/'],
                ]],
            ],
        ];
        $quiz = [
            'id' => "$book-$slug",
            'title' => 'TÍTULO DEL QUIZ',
            'book' => $book,
            'section' => $id,
            'questions' => [
                ['type' => 'choice', 'prompt' => 'She ___ a teacher.', 'options' => ['is', 'are', 'am'], 'answer' => 0, 'why' => 'Explicación de por qué.'],
                ['type' => 'input', 'prompt' => 'Completa: I ___ (be) happy.', 'answer' => 'am', 'why' => 'Explicación.'],
                ['type' => 'order', 'prompt' => 'Ordena la oración.', 'words' => ['I', 'like', 'English'], 'answer' => 'I like English', 'why' => 'Explicación.'],
            ],
        ];

        @mkdir(dirname($sectionPath), 0755, true);
        $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
        file_put_contents($sectionPath, json_encode($section, $flags)."\n");
        if (! file_exists($quizPath)) {
            file_put_contents($quizPath, json_encode($quiz, $flags)."\n");
        }

        $this->info("Listo: content/secciones/libro-$book/$slug.json y content/quizzes/$book-$slug.json");
        $this->line('Llena los textos y luego corre: php artisan content:check --online');

        return self::SUCCESS;
    }
}
