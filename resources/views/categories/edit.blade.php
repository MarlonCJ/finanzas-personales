@extends('layouts.app')

@section('title', 'Editar categoría — '.config('app.name'))
@section('header', 'Editar categoría')
@section('subheader', 'Actualiza los detalles de '.$category->name)

@section('content')
    <div class="mx-auto max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
        <form method="POST" action="{{ route('categories.update', $category) }}">
            @csrf
            @method('PUT')
            @include('categories._form', ['category' => $category])
        </form>
    </div>
@endsection
