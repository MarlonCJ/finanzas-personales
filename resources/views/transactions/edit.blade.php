@extends('layouts.app')

@section('title', 'Editar movimiento — '.config('app.name'))
@section('header', 'Editar movimiento')
@section('subheader', 'Al guardar, los saldos de las cuentas involucradas se recalcularán automáticamente.')

@section('content')
    <div class="mx-auto max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
        <form method="POST" action="{{ route('transactions.update', $transaction) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('transactions._form', ['transaction' => $transaction])
        </form>
    </div>
@endsection
