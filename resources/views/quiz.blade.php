@extends('layouts.app', ['tab' => 'practice', 'back' => $back, 'title' => 'Quiz: '.$quiz['title']])

@section('content')
<div class="wrap quiz" x-data="quiz(@js($client))">
    @include('partials.quiz-player', [
        'back' => $back,
        'afterUrl' => isset($quiz['section']) ? $back : route('practice'),
        'afterLabel' => isset($quiz['section']) ? 'Ver la explicación' : 'Otros quizzes',
    ])
</div>
@endsection
