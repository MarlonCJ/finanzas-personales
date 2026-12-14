@extends('layouts.app')

@section('title', 'Nuevo presupuesto — '.config('app.name'))
@section('header', 'Nuevo presupuesto')
@section('subheader', 'Define un tope mensual para una categoría de gasto.')

@section('content')
    <div class="mx-auto max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
        <form method="POST" action="{{ route('budgets.store') }}">
            @csrf
            @include('budgets._form')
        </form>
    </div>
@endsection
