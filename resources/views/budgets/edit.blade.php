@extends('layouts.app')

@section('title', 'Editar presupuesto — '.config('app.name'))
@section('header', 'Editar presupuesto')
@section('subheader', 'Ajusta el límite o el umbral de alerta de tu presupuesto.')

@section('content')
    <div class="mx-auto max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
        <form method="POST" action="{{ route('budgets.update', $budget) }}">
            @csrf
            @method('PUT')
            @include('budgets._form', ['budget' => $budget])
        </form>
    </div>
@endsection
