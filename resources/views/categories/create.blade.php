@extends('layouts.app')

@section('title', 'Nueva categoría — '.config('app.name'))
@section('header', 'Nueva categoría')
@section('subheader', 'Crea una categoría principal o subcategoría para clasificar tus movimientos.')

@section('content')
    <div class="mx-auto max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
        <form method="POST" action="{{ route('categories.store') }}">
            @csrf
            @include('categories._form')
        </form>
    </div>
@endsection
