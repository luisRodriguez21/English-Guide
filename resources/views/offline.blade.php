@extends('layouts.app', ['title' => 'Sin conexión'])

@section('content')
<div class="wrap">
    <div class="empty">
        <span style="font-size:3rem" aria-hidden="true">📴</span>
        <b style="color:var(--ink);font-size:1.2rem">Estás sin internet</b>
        <span>Esta página todavía no está guardada en tu celular. Las que ya abriste sí funcionan.</span>
        <span>Para tener todo sin internet, ve a <b>Recursos → Usar sin internet</b> cuando tengas conexión.</span>
        <a class="btn" href="{{ route('home') }}">Ir al inicio</a>
    </div>
</div>
@endsection
