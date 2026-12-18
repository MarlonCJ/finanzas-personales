<!DOCTYPE html>
<html lang="es" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0a2a66">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="manifest" href="/manifest.webmanifest?v=fynanzia2">
    <link rel="icon" type="image/x-icon" href="/icons/app.ico?v=fynanzia2">
    <link rel="icon" type="image/png" href="/icons/icon-192.png?v=fynanzia2">
    <link rel="apple-touch-icon" href="/icons/icon-192.png?v=fynanzia2">
    <title>@yield('title', config('fynanzia.name', 'Fynanzia'))</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans text-slate-900 antialiased">
    <div class="flex min-h-full flex-col justify-center px-4 py-10 sm:px-6 lg:px-8">
        <div class="sm:mx-auto sm:w-full sm:max-w-md">
            <a href="{{ route('home') }}" class="flex flex-col items-center justify-center">
                <img src="/images/fynanzia-logo.png" alt="Fynanzia — Tu dinero, tu control, tu futuro" class="h-14 w-auto object-contain">
            </a>
            <h1 class="mt-6 text-center text-2xl font-bold tracking-tight text-slate-900">
                @yield('heading')
            </h1>
            @hasSection('subheading')
                <p class="mt-1.5 text-center text-sm text-slate-600">
                    @yield('subheading')
                </p>
            @endif
        </div>

        <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
            <div class="rounded-2xl border border-slate-200 bg-white px-6 py-8 shadow-sm sm:px-8">
                <x-flash-messages />
                @yield('content')
            </div>
            <p class="mt-5 text-center text-xs text-slate-500">
                Desarrollado por <a href="{{ config('fynanzia.website') }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-[#0a2a66] hover:underline">{{ config('fynanzia.creator') }}</a> · {{ config('fynanzia.tagline') }}
            </p>
        </div>
    </div>
</body>
</html>
