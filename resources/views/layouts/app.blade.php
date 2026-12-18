@php
    $authUser = auth()->user();
    $uiSetting = $authUser->effectiveSetting();
    $avatarUrl = $authUser->avatar_path
        ? route('settings.avatar.show', ['v' => substr(md5($authUser->avatar_path), 0, 8)])
        : null;
    $userInitial = strtoupper(mb_substr($authUser->name, 0, 1));
    $shouldAutoOpenTutorial = $uiSetting->onboarding_completed_at === null && ! request()->routeIs('settings.*');
    $soundEnabled = (bool) ($uiSetting->sound_effects_enabled ?? true);
    $systemNotifications = app(\App\Services\SystemNotificationService::class)->forUser($authUser);
@endphp
<!DOCTYPE html>
<html
    lang="es"
    class="h-full bg-slate-50 {{ $uiSetting->theme === \App\Enums\UiTheme::Dark ? 'dark' : '' }}"
    data-theme="{{ $uiSetting->theme->value }}"
    data-density="{{ $uiSetting->density->value }}"
    data-privacy="{{ $uiSetting->hide_balances ? '1' : '0' }}"
    data-sound="{{ $soundEnabled ? '1' : '0' }}"
>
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
    @if ($uiSetting->theme === \App\Enums\UiTheme::System)
        <script>
            if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                document.documentElement.classList.add('dark');
            }
        </script>
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    class="h-full font-sans text-slate-900 antialiased"
    x-data="{
        mobileMenuOpen: false,
        sidebarCollapsed: {{ $uiSetting->sidebar_collapsed ? 'true' : 'false' }},
        privacyMode: {{ $uiSetting->hide_balances ? 'true' : 'false' }},
        soundEnabled: localStorage.getItem('fynanzia_sound') !== null ? localStorage.getItem('fynanzia_sound') === '1' : {{ $soundEnabled ? 'true' : 'false' }},
        notificationsOpen: false,
        readNotifIds: JSON.parse(localStorage.getItem('fynanzia_read_notifs') || '[]'),
        notifications: @js($systemNotifications),
        get unreadNotificationsCount() {
            return this.notifications.filter(n => !this.readNotifIds.includes(n.id)).length;
        },
        toggleNotifications() {
            this.notificationsOpen = !this.notificationsOpen;
            if (this.notificationsOpen && window.FynanziaSound) {
                window.FynanziaSound.notify();
            }
        },
        markAllNotificationsRead() {
            this.readNotifIds = this.notifications.map(n => n.id);
            localStorage.setItem('fynanzia_read_notifs', JSON.stringify(this.readNotifIds));
        },
        toggleSound() {
            this.soundEnabled = window.FynanziaSound ? window.FynanziaSound.toggle() : !this.soundEnabled;
        },
        canInstallPwa: false,
        isMobileDevice: /Android|iPhone|iPad|iPod/i.test(navigator.userAgent || ''),
        isFullscreen: false,
        togglePrivacy() {
            this.privacyMode = !this.privacyMode;
            document.documentElement.setAttribute('data-privacy', this.privacyMode ? '1' : '0');
        },
        async toggleFullscreen() {
            try {
                if (!document.fullscreenElement) {
                    await document.documentElement.requestFullscreen();
                    this.isFullscreen = true;
                } else {
                    await document.exitFullscreen();
                    this.isFullscreen = false;
                }
            } catch (e) {}
        },
        async installPwa() {
            if (!window.__pwaInstallPrompt) return;
            window.__pwaInstallPrompt.prompt();
            await window.__pwaInstallPrompt.userChoice;
            window.__pwaInstallPrompt = null;
            this.canInstallPwa = false;
        }
    }"
    @pwa-install-available.window="canInstallPwa = true"
    @pwa-installed.window="canInstallPwa = false"
    @fullscreenchange.document="isFullscreen = !!document.fullscreenElement"
>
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

            <div class="fixed inset-y-0 left-0 flex w-72 max-w-[85vw] flex-col bg-[#071a3f] text-slate-100 shadow-xl">
                <div class="flex h-16 items-center justify-between border-b border-white/10 px-4">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <img src="/icons/icon-192.png?v=fynanzia2" alt="Fynanzia" class="h-8 w-8 rounded-lg bg-white p-0.5 shadow-2xs">
                        <span class="truncate text-base font-extrabold tracking-tight text-white">FYNANZIA</span>
                    </div>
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

                <nav class="sidebar-scroll flex-1 space-y-1.5 overflow-y-auto px-3 py-4 text-base">
                    @include('layouts.partials.nav-links')
                </nav>

                {{-- Accesos rápidos en móvil: Privacidad + Tutorial + Pantalla completa --}}
                <div class="border-t border-slate-800 px-3 py-2.5 space-y-1">
                    <button
                        type="button"
                        @click="togglePrivacy()"
                        class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-200 transition hover:bg-slate-800 hover:text-white"
                    >
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                        <span x-text="privacyMode ? 'Mostrar saldos' : 'Modo privacidad'"></span>
                    </button>

                    <button
                        type="button"
                        @click="mobileMenuOpen = false; $dispatch('open-onboarding-tutorial')"
                        class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-200 transition hover:bg-slate-800 hover:text-white"
                    >
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" />
                        </svg>
                        <span>Tutorial de inicio</span>
                    </button>

                    <button
                        type="button"
                        @click="mobileMenuOpen = false; toggleFullscreen()"
                        class="flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-200 transition hover:bg-slate-800 hover:text-white"
                    >
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15" />
                        </svg>
                        <span x-text="isFullscreen ? 'Salir de pantalla completa' : 'Pantalla completa'"></span>
                    </button>
                </div>

                <div class="border-t border-slate-800 p-4">
                    <button
                        type="button"
                        x-show="canInstallPwa && isMobileDevice"
                        x-cloak
                        @click="installPwa()"
                        class="mb-3 flex w-full items-center justify-center gap-2 rounded-lg bg-teal-600/20 px-3 py-2 text-xs font-semibold text-teal-300 transition hover:bg-teal-600/30 hover:text-white"
                    >
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                        <span>Instalar en este celular</span>
                    </button>
                    <div class="mb-3 flex items-center gap-2.5">
                        @if ($avatarUrl)
                            <img src="{{ $avatarUrl }}" alt="Avatar" class="h-9 w-9 rounded-full object-cover ring-2 ring-slate-700">
                        @else
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-teal-600 text-xs font-bold text-white">{{ $userInitial }}</span>
                        @endif
                        <div class="min-w-0">
                            <div class="truncate text-sm font-medium text-white">{{ $authUser->name }}</div>
                            <div class="truncate text-xs text-slate-400">{{ $authUser->email }}</div>
                        </div>
                    </div>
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
        <aside
            :class="sidebarCollapsed ? 'lg:w-20' : 'lg:w-64'"
            class="hidden lg:fixed lg:inset-y-0 lg:z-40 lg:flex lg:flex-col bg-[#071a3f] text-slate-100 transition-all duration-200"
        >
            {{-- Botón externo flotante en la mitad del borde derecho de la barra lateral --}}
            <button
                type="button"
                @click="sidebarCollapsed = !sidebarCollapsed"
                title="Contraer / expandir menú"
                aria-label="Contraer / expandir menú"
                class="absolute top-1/2 -right-3.5 z-50 flex h-7 w-7 -translate-y-1/2 items-center justify-center rounded-full border border-slate-200 bg-white text-[#0a2a66] shadow-md transition hover:scale-105 hover:border-[#00c48c] hover:bg-[#e6fbf4]"
            >
                <svg class="h-3.5 w-3.5 transition-transform duration-200" :class="sidebarCollapsed ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                </svg>
            </button>

            <div
                :class="sidebarCollapsed ? 'justify-center px-2' : 'px-4'"
                class="flex h-16 shrink-0 items-center gap-2.5 border-b border-white/10"
            >
                <img
                    src="/icons/icon-192.png?v=fynanzia2"
                    alt="Fynanzia"
                    class="h-10 w-10 min-h-10 min-w-10 aspect-square shrink-0 rounded-xl bg-white object-contain p-1 shadow-2xs"
                >
                <div x-show="!sidebarCollapsed" class="min-w-0">
                    <span class="block truncate text-base font-extrabold tracking-wide text-white">FYNANZIA</span>
                    <span class="block truncate text-[10px] font-medium text-[#00c48c]">Tu dinero, tu control</span>
                </div>
            </div>

            <nav class="sidebar-scroll flex-1 space-y-1 overflow-y-auto px-3 py-4">
                @include('layouts.partials.nav-links')
            </nav>

            {{-- Accesos rápidos inferiores: Pantalla completa + Privacidad + Guía rápida --}}
            <div class="border-t border-slate-800 px-3 py-2.5 space-y-1">
                <button
                    type="button"
                    @click="toggleFullscreen()"
                    class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-xs font-medium text-slate-300 transition hover:bg-slate-800 hover:text-white"
                    title="Activar / salir de pantalla completa"
                >
                    <svg x-show="!isFullscreen" class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15" />
                    </svg>
                    <svg x-show="isFullscreen" x-cloak class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 9V4.5M9 9H4.5M9 9 3.75 3.75M9 15v4.5M9 15H4.5M9 15l-5.25 5.25M15 9h4.5M15 9V4.5M15 9l5.25-5.25M15 15h4.5M15 15v4.5m0-4.5 5.25 5.25" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-text="isFullscreen ? 'Salir de pantalla completa' : 'Pantalla completa'"></span>
                </button>

                <button
                    type="button"
                    @click="togglePrivacy()"
                    class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-xs font-medium text-slate-300 transition hover:bg-slate-800 hover:text-white"
                    title="Ocultar / mostrar saldos"
                >
                    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-text="privacyMode ? 'Mostrar saldos' : 'Modo privacidad'"></span>
                </button>

                <button
                    type="button"
                    data-no-sound="1"
                    @click="toggleSound()"
                    class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-xs font-medium text-slate-300 transition hover:bg-slate-800 hover:text-white"
                    title="Activar / desactivar sonidos"
                >
                    <svg x-show="soundEnabled" class="h-4 w-4 shrink-0 text-[#00c48c]" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.114 5.636a9 9 0 0 1 0 12.728M16.463 8.288a5.25 5.25 0 0 1 0 7.424M6.75 8.25l4.72-4.72a.75.75 0 0 1 1.28.53v15.88a.75.75 0 0 1-1.28.53l-4.72-4.72H4.51c-.88 0-1.704-.507-1.938-1.354A9.009 9.009 0 0 1 2.25 12c0-.83.112-1.633.322-2.396C2.806 8.756 3.63 8.25 4.51 8.25H6.75Z" />
                    </svg>
                    <svg x-show="!soundEnabled" x-cloak class="h-4 w-4 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.25 9.75 19.5 12m0 0 2.25 2.25M19.5 12l2.25-2.25M19.5 12l-2.25 2.25m-10.5-6 4.72-4.72a.75.75 0 0 1 1.28.53v15.88a.75.75 0 0 1-1.28.53l-4.72-4.72H4.51c-.88 0-1.704-.507-1.938-1.354A9.009 9.009 0 0 1 2.25 12c0-.83.112-1.633.322-2.396C2.806 8.756 3.63 8.25 4.51 8.25H6.75Z" />
                    </svg>
                    <span x-show="!sidebarCollapsed" x-text="soundEnabled ? 'Sonidos: Activados' : 'Sonidos: Silenciados'"></span>
                </button>

                <button
                    type="button"
                    @click="$dispatch('open-onboarding-tutorial')"
                    class="flex w-full items-center gap-3 rounded-lg px-3 py-2 text-xs font-medium text-slate-300 transition hover:bg-slate-800 hover:text-white"
                    title="Abrir tutorial de inicio"
                >
                    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" />
                    </svg>
                    <span x-show="!sidebarCollapsed">Tutorial de inicio</span>
                </button>
            </div>

            <div class="border-t border-slate-800 p-4">
                <div class="flex items-center gap-2.5">
                    @if ($avatarUrl)
                        <img src="{{ $avatarUrl }}" alt="Avatar" class="h-9 w-9 shrink-0 rounded-full object-cover ring-2 ring-slate-700">
                    @else
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-teal-600 text-xs font-bold text-white">{{ $userInitial }}</span>
                    @endif
                    <div x-show="!sidebarCollapsed" class="min-w-0">
                        <p class="truncate text-sm font-medium text-white">{{ $authUser->name }}</p>
                        <p class="truncate text-xs text-slate-400">{{ $authUser->email }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="mt-3">
                    @csrf
                    <button type="submit" class="flex w-full items-center justify-center rounded-lg bg-slate-800 px-3 py-2 text-xs font-semibold text-slate-200 transition hover:bg-slate-700">
                        <span x-show="!sidebarCollapsed">Cerrar sesión</span>
                        <span x-show="sidebarCollapsed" x-cloak title="Cerrar sesión">Salir</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main content area --}}
        <div :class="sidebarCollapsed ? 'lg:pl-20' : 'lg:pl-64'" class="transition-all duration-200">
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
                <a href="{{ route('settings.edit') }}" class="flex items-center">
                    @if ($avatarUrl)
                        <img src="{{ $avatarUrl }}" alt="Avatar" class="h-8 w-8 rounded-full object-cover ring-1 ring-slate-300">
                    @else
                        <span class="rounded-full bg-teal-50 px-2.5 py-1 text-xs font-semibold text-teal-700">{{ $userInitial }}</span>
                    @endif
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
                        <div class="flex flex-wrap items-center gap-2">
                            {{-- Campana del Centro de Notificaciones de Fynanzia --}}
                            <div class="relative">
                                <button
                                    type="button"
                                    data-no-sound="1"
                                    @click="toggleNotifications()"
                                    class="relative inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 shadow-2xs transition hover:bg-slate-50 hover:text-[#0a2a66]"
                                    title="Notificaciones del sistema"
                                    aria-label="Notificaciones del sistema"
                                >
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                                    </svg>
                                    <span
                                        x-show="unreadNotificationsCount > 0"
                                        x-text="unreadNotificationsCount"
                                        x-cloak
                                        class="absolute -top-1 -right-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white shadow-xs"
                                    ></span>
                                </button>

                                <div
                                    x-show="notificationsOpen"
                                    x-transition:enter="transition ease-out duration-200"
                                    x-transition:enter-start="opacity-0 translate-y-2 scale-95"
                                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                    x-transition:leave="transition ease-in duration-150"
                                    x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                    x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                                    @click.outside="notificationsOpen = false"
                                    x-cloak
                                    class="absolute right-0 z-50 mt-2 w-80 max-w-[90vw] overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl"
                                >
                                    <div class="flex items-center justify-between border-b border-slate-100 bg-[#071a3f] px-4 py-3 text-white">
                                        <span class="text-xs font-bold tracking-wide">Notificaciones · Fynanzia</span>
                                        <button
                                            type="button"
                                            x-show="unreadNotificationsCount > 0"
                                            @click="markAllNotificationsRead()"
                                            class="text-[11px] font-semibold text-[#00c48c] hover:underline"
                                        >
                                            Marcar leídas
                                        </button>
                                    </div>
                                    <div class="max-h-80 divide-y divide-slate-100 overflow-y-auto">
                                        <template x-for="item in notifications" :key="item.id">
                                            <a
                                                :href="item.route"
                                                class="block px-4 py-3 transition hover:bg-slate-50"
                                                :class="readNotifIds.includes(item.id) ? 'opacity-70' : ''"
                                            >
                                                <div class="flex items-center justify-between gap-2">
                                                    <span
                                                        class="text-xs font-bold"
                                                        :class="item.level === 'danger' ? 'text-rose-700' : (item.level === 'warning' ? 'text-amber-700' : (item.level === 'success' ? 'text-emerald-700' : 'text-[#0a2a66]'))"
                                                        x-text="item.title"
                                                    ></span>
                                                    <span class="text-[10px] text-slate-400" x-text="item.time"></span>
                                                </div>
                                                <p class="mt-0.5 text-xs text-slate-600" x-text="item.message"></p>
                                                <span class="mt-1 inline-block text-[11px] font-semibold text-[#0a2a66]" x-text="item.action + ' →'"></span>
                                            </a>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            @hasSection('actions')
                                @yield('actions')
                            @endif
                        </div>
                    </div>
                @endif

                <x-drive-sync-alert />
                <x-flash-messages />

                @yield('content')
            </main>
        </div>
    </div>

    {{-- Modal interactivo del Tutorial de Inicio --}}
    <x-onboarding-tutorial :auto-open="$shouldAutoOpenTutorial" />

    {{-- Modal de confirmación corporativo Fynanzia (reemplaza confirm() nativo que muestra la IP) --}}
    <div
        id="fynanziaConfirmModal"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
        role="dialog"
        aria-modal="true"
    >
        <div class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
            <div class="flex items-center gap-3 border-b border-slate-100 bg-[#071a3f] px-5 py-3.5 text-white">
                <img src="/icons/icon-192.png?v=fynanzia2" alt="Fynanzia" class="h-7 w-7 rounded-lg bg-white p-0.5">
                <span class="text-sm font-extrabold tracking-wide">Fynanzia</span>
            </div>
            <div class="p-5">
                <p id="fynanziaConfirmText" class="text-sm leading-relaxed text-slate-700"></p>
                <div class="mt-5 flex items-center justify-end gap-2.5">
                    <button
                        type="button"
                        id="fynanziaConfirmCancel"
                        class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                    >
                        Cancelar
                    </button>
                    <button
                        type="button"
                        id="fynanziaConfirmAccept"
                        class="rounded-xl bg-[#0a2a66] px-4 py-2 text-xs font-bold text-white transition hover:bg-[#071e4a]"
                    >
                        Confirmar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const modal = document.getElementById('fynanziaConfirmModal');
            const textEl = document.getElementById('fynanziaConfirmText');
            const btnCancel = document.getElementById('fynanziaConfirmCancel');
            const btnAccept = document.getElementById('fynanziaConfirmAccept');
            let pendingForm = null;

            function closeModal() {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                pendingForm = null;
            }

            btnCancel.addEventListener('click', closeModal);
            modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
            btnAccept.addEventListener('click', () => {
                if (pendingForm) {
                    const formToSubmit = pendingForm;
                    closeModal();
                    formToSubmit.dataset.fynanziaConfirmed = '1';
                    formToSubmit.submit();
                }
            });

            document.querySelectorAll('form[onsubmit]').forEach((form) => {
                const raw = form.getAttribute('onsubmit') || '';
                const match = raw.match(/confirm\((['"])([\s\S]*?)\1\)/);
                if (!match) return;
                const message = match[2];
                form.removeAttribute('onsubmit');
                form.addEventListener('submit', (e) => {
                    if (form.dataset.fynanziaConfirmed === '1') {
                        return;
                    }
                    e.preventDefault();
                    pendingForm = form;
                    textEl.textContent = message;
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                });
            });
        })();
    </script>
</body>
</html>
