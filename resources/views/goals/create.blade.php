@extends('layouts.app')

@section('title', 'Nueva meta — '.config('app.name'))
@section('header', 'Nueva meta de ahorro')
@section('subheader', 'Establece un monto objetivo y una fecha para hacer seguimiento a tu progreso.')

@section('content')
    <div class="mx-auto max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
        <form method="POST" action="{{ route('goals.store') }}">
            @csrf
            @include('goals._form')
        </form>
    </div>
@endsection
