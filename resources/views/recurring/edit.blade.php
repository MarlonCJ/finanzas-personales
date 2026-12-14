@extends('layouts.app')

@section('title', 'Editar recurrente — '.config('app.name'))
@section('header', 'Editar movimiento recurrente')
@section('subheader', 'Modifica monto, cuenta, frecuencia o próxima fecha de ejecución.')

@section('content')
    <div class="mx-auto max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
        <form method="POST" action="{{ route('recurring.update', $recurring) }}">
            @csrf
            @method('PUT')
            @include('recurring._form', ['recurring' => $recurring])
        </form>
    </div>
@endsection
