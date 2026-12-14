@extends('layouts.app')

@section('title', 'Mi perfil — '.config('app.name'))
@section('header', 'Mi perfil')
@section('subheader', 'Administra tus datos personales, moneda preferida y seguridad de acceso.')

@section('content')
    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Información del perfil --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
            <h2 class="text-base font-semibold text-slate-900">Información personal</h2>
            <p class="mt-1 text-sm text-slate-500">Actualiza tu nombre, correo y moneda base.</p>

            <form method="POST" action="{{ route('profile.update') }}" class="mt-5 space-y-4">
                @csrf
                @method('PATCH')

                <div>
                    <label for="name" class="block text-sm font-medium text-slate-700">Nombre completo</label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name', $user->name) }}"
                        required
                        class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 focus:outline-none"
                    >
                    @error('name')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700">Correo electrónico</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email', $user->email) }}"
                        required
                        class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 focus:outline-none"
                    >
                    @error('email')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="default_currency" class="block text-sm font-medium text-slate-700">Moneda base</label>
                    <select
                        id="default_currency"
                        name="default_currency"
                        class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 focus:outline-none"
                    >
                        <option value="COP" @selected(old('default_currency', $user->default_currency) === 'COP')>COP — Peso colombiano</option>
                        <option value="USD" @selected(old('default_currency', $user->default_currency) === 'USD')>USD — Dólar estadounidense</option>
                        <option value="EUR" @selected(old('default_currency', $user->default_currency) === 'EUR')>EUR — Euro</option>
                    </select>
                    @error('default_currency')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-2">
                    <button
                        type="submit"
                        class="rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-teal-800"
                    >
                        Guardar cambios
                    </button>
                </div>
            </form>
        </section>

        {{-- Cambio de contraseña --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
            <h2 class="text-base font-semibold text-slate-900">Seguridad y contraseña</h2>
            <p class="mt-1 text-sm text-slate-500">Usa una contraseña segura con al menos 8 caracteres, letras y números.</p>

            <form method="POST" action="{{ route('profile.password.update') }}" class="mt-5 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="block text-sm font-medium text-slate-700">Contraseña actual</label>
                    <input
                        id="current_password"
                        name="current_password"
                        type="password"
                        required
                        autocomplete="current-password"
                        class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 focus:outline-none"
                    >
                    @error('current_password')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700">Nueva contraseña</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="new-password"
                        class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 focus:outline-none"
                    >
                    @error('password')
                        <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-slate-700">Confirmar nueva contraseña</label>
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        required
                        autocomplete="new-password"
                        class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 focus:outline-none"
                    >
                </div>

                <div class="pt-2">
                    <button
                        type="submit"
                        class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-slate-800"
                    >
                        Actualizar contraseña
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection
