<?php

namespace Tests\Feature;

use App\Support\Content;
use App\Support\Inline;
use Tests\TestCase;

class GuideTest extends TestCase
{
    public function test_main_pages_load(): void
    {
        foreach (['/', '/buscar', '/practicar', '/repaso', '/libro/1', '/libro/2', '/libro/3', '/quiz/mix-3'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_every_section_of_every_book_loads(): void
    {
        foreach (app(Content::class)->books() as $n => $book) {
            foreach ($book['lessons'] as $lesson) {
                foreach ($lesson['sections'] as $s) {
                    $this->get(Content::sectionUrl($n, $s['id']))->assertOk();
                }
            }
        }
    }

    public function test_basics_pages_load(): void
    {
        $this->get('/basicos')->assertOk()->assertSee('Lo básico');
        foreach (array_keys(app(Content::class)->basics()) as $slug) {
            $this->get(route('basic', $slug))->assertOk();
        }
        $this->get('/basicos/no-existe')->assertNotFound();
    }

    public function test_every_quiz_loads_and_answers_are_valid(): void
    {
        foreach (app(Content::class)->quizzes() as $id => $quiz) {
            $this->get(route('quiz', $id))->assertOk()->assertSee($quiz['title']);
            foreach ($quiz['questions'] as $q) {
                if ($q['type'] === 'order') {
                    $this->assertEqualsCanonicalizing(explode(' ', $q['answer']), $q['words'], "$id: palabras y respuesta no coinciden");
                } elseif ($q['type'] === 'input') {
                    $this->assertIsString($q['answer'], "$id: la respuesta escrita debe ser texto");
                    $this->assertStringContainsString('___', $q['prompt'], "$id: falta el espacio ___");
                } else {
                    $this->assertArrayHasKey($q['answer'], $q['options'], "$id: la respuesta no está entre las opciones");
                }
            }
        }
    }

    public function test_rich_section_shows_its_blocks(): void
    {
        $this->get('/libro/3/8a')->assertOk()
            ->assertSee('Reduced relative clauses')
            ->assertSee('figure out')
            ->assertSee('<mark>eating</mark>', false);
    }

    public function test_unknown_pages_return_404(): void
    {
        $this->get('/libro/9')->assertNotFound();
        $this->get('/libro/3/20a')->assertNotFound();
        $this->get('/quiz/no-existe')->assertNotFound();
    }

    public function test_inline_markup_escapes_html(): void
    {
        $this->assertSame('<b>hi</b> &lt;script&gt; <mark>x</mark> <i>y</i>', Inline::toHtml('**hi** <script> ==x== *y*'));
        $this->assertSame('What he said was true.', Inline::plain('[[S:What he said]] was true.'));
    }
}
