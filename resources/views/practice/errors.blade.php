@extends('layouts.app', ['tab' => 'practice', 'back' => route('practice'), 'title' => 'Repasar mis errores'])

@section('content')
<div class="wrap quiz" x-data="{ data: errorQuiz() }">
    <template x-if="!data.questions.length">
        <div class="stack">
            <h1>Repasar mis errores</h1>
            <div class="empty card">
                <span style="font-size:2.4rem" aria-hidden="true">🎯</span>
                <b style="color:var(--ink)">No tienes errores por repasar</b>
                <span>Cada pregunta que falles en un quiz se guarda aquí. Cuando la contestes bien, sale de la lista.</span>
                <a class="btn" href="{{ route('practice') }}">Ir a los quizzes</a>
            </div>
        </div>
    </template>
    <template x-if="data.questions.length">
        <div class="quiz" x-data="quiz(data)">
            @include('partials.quiz-player', ['back' => route('practice'), 'afterUrl' => route('practice'), 'afterLabel' => 'Volver a Practicar'])
        </div>
    </template>
</div>
@endsection
