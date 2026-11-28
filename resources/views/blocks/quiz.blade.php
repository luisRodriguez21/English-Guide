@php $q = $quizzes[$block['quiz']] ?? null; @endphp
@if ($q)
<section class="block" @if ($anchor) id="{{ $anchor }}" @endif>
    <a class="cta-quiz" href="{{ route('quiz', $q['id']) }}">
        <span class="t">
            <span class="eyebrow" style="color:inherit;opacity:.8">Quiz del tema</span>
            <h3>{{ $q['title'] }}</h3>
            <span style="opacity:.85">{{ count($q['questions']) }} preguntas con explicación inmediata</span>
        </span>
        @include('partials.icon', ['name' => 'play', 'size' => 26])
    </a>
</section>
@endif
