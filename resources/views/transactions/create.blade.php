@extends('layouts.app')

@section('title', 'Nuevo movimiento — '.config('app.name'))
@section('header', 'Nuevo movimiento')
@section('subheader', 'Registra un ingreso, gasto o transferencia entre tus cuentas.')

@section('content')
    <div class="mx-auto max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
        <form method="POST" action="{{ route('transactions.store') }}" enctype="multipart/form-data">
            @csrf
            @include('transactions._form')
        </form>
    </div>
@endsection
