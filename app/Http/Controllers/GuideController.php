<?php

namespace App\Http\Controllers;

use App\Support\Content;
use Illuminate\Http\Request;

class GuideController extends Controller
{
    public function __construct(private Content $content) {}

    public function home()
    {
        return view('home', [
            'books' => $this->content->books(),
            'basics' => $this->content->basics(),
            'quizzes' => array_filter([$this->content->quiz('1-1a'), $this->content->quiz('checkpoint-1')]),
            'decks' => $this->content->decks(),
            'start' => ['n' => 1, 'id' => '1A', 'title' => $this->content->rich(1, '1A')['title'] ?? 'Libro 1 · 1A'],
        ]);
    }

    public function book(int $book)
    {
        $data = $this->content->book($book) ?? abort(404);

        return view('book', ['book' => $data, 'books' => $this->content->books(), 'content' => $this->content]);
    }

    public function section(int $book, string $section)
    {
        $found = $this->content->section($book, $section) ?? abort(404);

        return view('section', $found + [
            'title' => $this->content->sectionTitle($found['section'], $found['rich']),
            'quizzes' => $this->content->quizzes(),
            'otherTitle' => $found['other'] ? $this->content->sectionTitle($found['other'], $this->content->rich($book, $found['other']['id'])) : null,
        ]);
    }

    public function checkpoint(int $book)
    {
        $cp = $this->content->checkpoint($book) ?? abort(404);

        return view('checkpoint', $cp + ['content' => $this->content]);
    }

    public function basics()
    {
        return view('basics', ['basics' => $this->content->basics()]);
    }

    public function basic(string $slug)
    {
        $basic = $this->content->basic($slug) ?? abort(404);
        $all = array_values($this->content->basics());
        $i = array_search($slug, array_column($all, 'slug'));

        return view('basic', [
            'basic' => $basic,
            'prev' => $all[$i - 1] ?? null,
            'next' => $all[$i + 1] ?? null,
        ]);
    }

    public function offline()
    {
        return view('offline');
    }

    /** Todas las páginas que se guardan con "Descargar todo para usar sin internet". */
    public function offlineUrls()
    {
        $urls = [route('home', [], false), route('basics', [], false), route('practice', [], false), route('review', [], false), route('search', [], false), route('resources', [], false)];
        foreach ($this->content->books() as $n => $book) {
            $urls[] = route('book', $n, false);
            if ($this->content->checkpoint($n)) {
                $urls[] = route('checkpoint', $n, false);
            }
            foreach ($book['lessons'] as $lesson) {
                foreach ($lesson['sections'] as $s) {
                    $urls[] = route('section', ['book' => $n, 'section' => strtolower($s['id'])], false);
                }
            }
        }
        foreach (array_keys($this->content->basics()) as $slug) {
            $urls[] = route('basic', $slug, false);
        }
        foreach (array_keys($this->content->quizzes()) as $id) {
            $urls[] = route('quiz', $id, false);
        }
        foreach (['practice.errors', 'practice.dictation', 'practice.listening', 'practice.speaking'] as $name) {
            if (\Illuminate\Support\Facades\Route::has($name)) {
                $urls[] = route($name, [], false);
            }
        }

        return response()->json(array_values(array_unique($urls)));
    }

    public function resources()
    {
        return view('resources');
    }

    public function search(Request $request)
    {
        return view('search', [
            'q' => (string) $request->query('q', ''),
            'fromUrl' => $request->has('q'),
            'index' => $this->content->searchIndex(),
            'books' => $this->content->books(),
            'synonyms' => $this->content->synonyms(),
        ]);
    }

    public function practice()
    {
        $soon = [];
        foreach ($this->content->book(3)['lessons'] as $lesson) {
            foreach ($lesson['sections'] as $s) {
                if (! $this->content->rich(3, $s['id']) && count($soon) < 6) {
                    $soon[] = ['n' => 3, 'id' => $s['id'], 'title' => $s['grammar'][0] ?? $s['id']];
                }
            }
        }

        return view('practice', ['quizzes' => $this->content->quizzes(), 'soon' => $soon]);
    }

    public function practiceErrors()
    {
        return view('practice.errors');
    }

    public function practiceDictation()
    {
        return view('practice.dictation', ['sentences' => $this->content->dictationSentences(), 'books' => $this->content->books()]);
    }

    public function practiceListening()
    {
        return view('practice.listening', ['decks' => $this->content->wordDecks()]);
    }

    public function practiceSpeaking()
    {
        return view('practice.speaking', ['decks' => $this->content->wordDecks()]);
    }

    public function quiz(string $quiz)
    {
        $data = $this->content->quiz($quiz) ?? abort(404);

        return view('quiz', [
            'quiz' => $data,
            'client' => $this->content->quizForClient($data),
            'back' => isset($data['section']) ? Content::sectionUrl($data['book'], $data['section'])
                : ($data['kind'] === 'checkpoint' ? route('checkpoint', $data['book']) : route('practice')),
        ]);
    }

    public function review()
    {
        return view('review', ['decks' => $this->content->decks(), 'firstQuiz' => array_key_first($this->content->quizzes())]);
    }
}
