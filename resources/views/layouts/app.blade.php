<!DOCTYPE html>
<html lang="es" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name', 'Finanzas Personales'))</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans text-slate-900 antialiased" x-data="{ mobileMenuOpen: false }">
    <div class="min-h-full">
        {{-- Mobile drawer overlay --}}
        <div
            x-show="mobileMenuOpen"
            x-cloak
            class="fixed inset-0 z-50 lg:hidden"
            role="dialog"
            aria-modal="true"
        >
            <div
                x-show="mobileMenuOpen"
                x-transition.opacity
                class="fixed inset-0 bg-slate-900/60"
                @click="mobileMenuOpen = false"
            ></div>

            <div class="fixed inset-y-0 left-0 flex w-72 max-w-[85vw] flex-col bg-slate-900 text-slate-100 shadow-xl">
                <div class="flex h-16 items-center justify-between border-b border-slate-800 px-5">
                    <span class="text-base font-bold tracking-tight text-white">{{ config('app.name', 'Finanzas Personales') }}</span>
                    <button
                        type="button"
                        @click="mobileMenuOpen = false"
                        class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-800 hover:text-white"
                        aria-label="Cerrar menú"
                    >
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <nav class="flex-1 space-y-1 px-3 py-4">
                    @include('layouts.partials.nav-links')
                </nav>

                <div class="border-t border-slate-800 p-4">
                    <div class="mb-3 truncate text-sm font-medium text-white">{{ auth()->user()->name }}</div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-lg bg-slate-800 px-3 py-2 text-sm font-medium text-slate-200 hover:bg-slate-700">
                            Cerrar sesión
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Desktop sidebar --}}
        <aside class="hidden lg:fixed lg:inset-y-0 lg:z-40 lg:flex lg:w-64 lg:flex-col bg-slate-900 text-slate-100">
            <div class="flex h-16 shrink-0 items-center gap-2.5 border-b border-slate-800 px-5">
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-600 text-white">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z" />
                    </svg>
                </span>
                <span class="truncate text-base font-bold tracking-tight text-white">{{ config('app.name', 'Finanzas Personales') }}</span>
            </div>

            <nav class="flex-1 space-y-1 px-3 py-4">
                @include('layouts.partials.nav-links')
            </nav>

            <div class="border-t border-slate-800 p-4">
                <div class="flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium text-white">{{ auth()->user()->name }}</p>
                        <p class="truncate text-xs text-slate-400">{{ auth()->user()->email }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="mt-3">
                    @csrf
                    <button type="submit" class="flex w-full items-center justify-center rounded-lg bg-slate-800 px-3 py-2 text-xs font-semibold text-slate-200 transition hover:bg-slate-700">
                        Cerrar sesión
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main content area --}}
        <div class="lg:pl-64">
            {{-- Mobile topbar --}}
            <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 shadow-2xs sm:px-6 lg:hidden">
                <button
                    type="button"
                    @click="mobileMenuOpen = true"
                    class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 hover:text-slate-900"
                    aria-label="Abrir menú"
                >
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>
                <span class="text-base font-bold text-slate-900">@yield('header', config('app.name', 'Finanzas Personales'))</span>
                <a href="{{ route('profile.edit') }}" class="rounded-full bg-teal-50 px-2.5 py-1 text-xs font-semibold text-teal-700">
                    {{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                </a>
            </header>

            <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                @hasSection('header')
                    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h1 class="text-2xl font-bold tracking-tight text-slate-900">@yield('header')</h1>
                            @hasSection('subheader')
                                <p class="mt-1 text-sm text-slate-600">@yield('subheader')</p>
                            @endif
                        </div>
                        @hasSection('actions')
                            <div class="flex flex-wrap items-center gap-2">
                                @yield('actions')
                            </div>
                        @endif
                    </div>
                @endif

                <x-flash-messages />

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
