@extends('layouts.app', ['title' => 'No encontrado'])

@section('content')
<div class="wrap"><div class="empty"><b style="color:var(--ink)">No encontramos esa página</b><a class="btn" href="{{ route('home') }}">Ir al inicio</a></div></div>
@endsection
