@extends('layouts.app')

@section('title', 'Editar meta — '.config('app.name'))
@section('header', 'Editar meta de ahorro')
@section('subheader', 'Actualiza los parámetros de '.$goal->name)

@section('content')
    <div class="mx-auto max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
        <form method="POST" action="{{ route('goals.update', $goal) }}">
            @csrf
            @method('PUT')
            @include('goals._form', ['goal' => $goal])
        </form>
    </div>
@endsection
