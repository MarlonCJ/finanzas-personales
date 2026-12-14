@extends('layouts.app')

@section('title', 'Editar cuenta — '.config('app.name'))
@section('header', 'Editar cuenta')
@section('subheader', 'Modifica los datos de '.$account->name)

@section('content')
    <div class="mx-auto max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
        <form method="POST" action="{{ route('accounts.update', $account) }}">
            @csrf
            @method('PUT')
            @include('accounts._form', ['account' => $account])
        </form>
    </div>
@endsection
