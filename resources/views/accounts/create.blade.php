@extends('layouts.app')

@section('title', 'Nueva cuenta — '.config('app.name'))
@section('header', 'Nueva cuenta')
@section('subheader', 'Agrega una nueva cuenta para llevar el control de tu saldo.')

@section('content')
    <div class="mx-auto max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
        <form method="POST" action="{{ route('accounts.store') }}">
            @csrf
            @include('accounts._form')
        </form>
    </div>
@endsection
