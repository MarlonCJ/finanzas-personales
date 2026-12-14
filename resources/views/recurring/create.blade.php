@extends('layouts.app')

@section('title', 'Nuevo recurrente — '.config('app.name'))
@section('header', 'Nuevo movimiento recurrente')
@section('subheader', 'Programa un pago, suscripción, ingreso o transferencia periódica.')

@section('content')
    <div class="mx-auto max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
        <form method="POST" action="{{ route('recurring.store') }}">
            @csrf
            @include('recurring._form')
        </form>
    </div>
@endsection
