@extends('layouts.app')

@section('title', 'Configuración del sistema — '.config('app.name'))
@section('header', 'Configuración del sistema')
@section('subheader', 'Personaliza el comportamiento de la interfaz, colores, tu imagen de usuario y el tutorial de inicio.')

@section('content')
    @php
        $avatarUrl = $user->avatar_path
            ? route('settings.avatar.show', ['v' => substr(md5($user->avatar_path), 0, 8)])
            : null;
        $initial = strtoupper(mb_substr($user->name, 0, 1));
        $selectedAccent = old('accent_color', $setting->accent_color->value);
        $selectedTheme = old('theme', $setting->theme->value);
        $selectedDensity = old('density', $setting->density->value);
        $palettesJson = collect($accentColors)->mapWithKeys(fn ($c) => [$c->value => $c->palette()])->all();
    @endphp

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Columna izquierda: Avatar y Tutorial --}}
        <div class="space-y-6">
            {{-- Imagen de usuario --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
                <h2 class="text-base font-semibold text-slate-900">Imagen de usuario</h2>
                <p class="mt-1 text-xs text-slate-500">Se almacena en disco privado y se muestra en tu barra lateral.</p>

                <div class="mt-5 flex items-center gap-4">
                    @if ($avatarUrl)
                        <img src="{{ $avatarUrl }}" alt="Avatar actual" class="h-16 w-16 rounded-full object-cover ring-2 ring-slate-200">
                    @else
                        <span class="flex h-16 w-16 items-center justify-center rounded-full bg-teal-600 text-xl font-bold text-white">
                            {{ $initial }}
                        </span>
                    @endif
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-900">{{ $user->name }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('settings.avatar.update') }}" enctype="multipart/form-data" class="mt-5 space-y-3">
                    @csrf
                    <div>
                        <label for="avatar" class="block text-xs font-medium text-slate-600">Subir nueva imagen (JPG, PNG, WEBP · máx. 2 MB)</label>
                        <input
                            id="avatar"
                            name="avatar"
                            type="file"
                            accept=".jpg,.jpeg,.png,.webp"
                            required
                            class="mt-1.5 block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-teal-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-teal-700 hover:file:bg-teal-100"
                        >
                        @error('avatar')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <button type="submit" class="w-full rounded-xl bg-teal-700 px-4 py-2 text-xs font-semibold text-white transition hover:bg-teal-800">
                        Guardar imagen
                    </button>
                </form>

                @if ($avatarUrl)
                    <form method="POST" action="{{ route('settings.avatar.destroy') }}" class="mt-2">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="w-full rounded-xl border border-rose-200 px-4 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-50">
                            Eliminar imagen actual
                        </button>
                    </form>
                @endif
            </section>

            {{-- Tutorial de inicio --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-semibold text-slate-900">Tutorial de inicio</h2>
                    @if ($setting->onboarding_completed_at)
                        <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Completado</span>
                    @else
                        <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700">Pendiente</span>
                    @endif
                </div>
                <p class="mt-1.5 text-xs leading-relaxed text-slate-600">
                    Recorre paso a paso cómo crear cuentas, clasificar categorías, registrar transferencias, controlar presupuestos y programar pagos recurrentes.
                </p>

                <div class="mt-4 space-y-2">
                    <button
                        type="button"
                        @click="$dispatch('open-onboarding-tutorial')"
                        class="w-full rounded-xl bg-teal-700 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-teal-800"
                    >
                        Abrir tutorial interactivo ahora
                    </button>

                    <form method="POST" action="{{ route('settings.tutorial.reset') }}">
                        @csrf
                        <button type="submit" class="w-full rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                            Reiniciar tutorial en el Dashboard
                        </button>
                    </form>
                </div>
            </section>

            {{-- Desinstalar / Restablecer aplicación --}}
            <section class="rounded-2xl border border-rose-200 bg-white p-6 shadow-2xs">
                <h2 class="text-base font-semibold text-rose-700">Desinstalar aplicación</h2>
                <p class="mt-1.5 text-xs leading-relaxed text-slate-600">
                    Elimina el acceso directo del Escritorio y restablece el instalador. Opcionalmente puedes borrar también tu base de datos local.
                </p>

                <form
                    method="POST"
                    action="{{ route('settings.uninstall') }}"
                    onsubmit="return confirm('¿Seguro que deseas desinstalar/restablecer Finanzas Personales en este equipo?');"
                    class="mt-4 space-y-3"
                >
                    @csrf
                    <label class="flex items-start gap-2.5 text-xs text-slate-700">
                        <input type="hidden" name="delete_data" value="0">
                        <input type="checkbox" name="delete_data" value="1" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-rose-600 focus:ring-rose-600">
                        <span>Eliminar también mi archivo local de datos financieros (recomendamos hacer copia de seguridad antes).</span>
                    </label>
                    <button type="submit" class="w-full rounded-xl border border-rose-300 bg-rose-50 px-4 py-2 text-xs font-semibold text-rose-700 transition hover:bg-rose-100">
                        Desinstalar de este equipo
                    </button>
                </form>
            </section>
        </div>

        {{-- Columna derecha (2/3): Apariencia, colores y comportamiento con vista previa en vivo --}}
        <form
            method="POST"
            action="{{ route('settings.update') }}"
            x-data='{
                theme: @json($selectedTheme),
                accent: @json($selectedAccent),
                density: @json($selectedDensity),
                hideBalances: {{ (bool) old("hide_balances", $setting->hide_balances) ? "true" : "false" }},
                palettes: @json($palettesJson),
                applyTheme() {
                    const root = document.documentElement;
                    const prefersDark = window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches;
                    const isDark = this.theme === "dark" || (this.theme === "system" && prefersDark);
                    root.classList.toggle("dark", isDark);
                    root.setAttribute("data-theme", this.theme);
                },
                applyAccent(key) {
                    this.accent = key;
                    const p = this.palettes[key];
                    if (!p) return;
                    const s = document.documentElement.style;
                    s.setProperty("--brand-50", p["50"]);
                    s.setProperty("--brand-100", p["100"]);
                    s.setProperty("--brand-600", p["600"]);
                    s.setProperty("--brand-700", p["700"]);
                    s.setProperty("--brand-800", p["800"]);
                },
                applyDensity() {
                    document.documentElement.setAttribute("data-density", this.density);
                },
                applyPrivacy() {
                    document.documentElement.setAttribute("data-privacy", this.hideBalances ? "1" : "0");
                }
            }'
            class="lg:col-span-2 space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs"
        >
            @csrf
            @method('PUT')

            <div>
                <h2 class="text-base font-semibold text-slate-900">Apariencia y colores</h2>
                <p class="mt-1 text-xs text-slate-500">Los cambios se previsualizan al instante. Pulsa <strong>Guardar configuración</strong> para conservarlos.</p>

                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="theme" class="block text-sm font-medium text-slate-700">Tema visual</label>
                        <select
                            id="theme"
                            name="theme"
                            x-model="theme"
                            @change="applyTheme()"
                            class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                        >
                            @foreach ($themes as $themeOption)
                                <option value="{{ $themeOption->value }}">
                                    {{ $themeOption->label() }}
                                </option>
                            @endforeach
                        </select>
                        @error('theme') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="density" class="block text-sm font-medium text-slate-700">Densidad de interfaz</label>
                        <select
                            id="density"
                            name="density"
                            x-model="density"
                            @change="applyDensity()"
                            class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                        >
                            @foreach ($densities as $densityOption)
                                <option value="{{ $densityOption->value }}">
                                    {{ $densityOption->label() }}
                                </option>
                            @endforeach
                        </select>
                        @error('density') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Identidad corporativa fija de Fynanzia (sin cambio de color) --}}
                <input type="hidden" name="accent_color" value="{{ $selectedAccent }}">
                <div class="mt-5 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
                    <div class="flex items-center gap-3">
                        <img src="/icons/icon-192.png" alt="Fynanzia" class="h-11 w-11 rounded-xl bg-white p-1 shadow-2xs ring-1 ring-slate-200">
                        <div>
                            <p class="text-sm font-bold text-slate-900">Identidad oficial Fynanzia · v{{ config('fynanzia.version') }}</p>
                            <p class="text-xs text-slate-500">{{ config('fynanzia.tagline') }} · Desarrollado por <a href="{{ config('fynanzia.website') }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-teal-700 hover:underline">{{ config('fynanzia.creator') }}</a></p>
                        </div>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="h-5 w-5 rounded-full ring-1 ring-black/10" style="background-color: #0a2a66" title="Azul corporativo Fynanzia"></span>
                        <span class="h-5 w-5 rounded-full ring-1 ring-black/10" style="background-color: #00c48c" title="Verde menta Fynanzia"></span>
                    </div>
                </div>
            </div>

            <div class="border-t border-slate-100 pt-6">
                <h2 class="text-base font-semibold text-slate-900">Comportamiento de interfaz</h2>
                <p class="mt-1 text-xs text-slate-500">Define cómo se comporta la navegación y la visualización de datos sensibles.</p>

                <div class="mt-4 space-y-3.5">
                    <div>
                        <label for="default_landing_route" class="block text-sm font-medium text-slate-700">Pantalla inicial al iniciar sesión</label>
                        <select
                            id="default_landing_route"
                            name="default_landing_route"
                            class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none sm:max-w-sm"
                        >
                            @foreach ($landingRoutes as $routeKey => $routeLabel)
                                <option value="{{ $routeKey }}" @selected(old('default_landing_route', $setting->default_landing_route) === $routeKey)>
                                    {{ $routeLabel }}
                                </option>
                            @endforeach
                        </select>
                        @error('default_landing_route') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <label class="flex items-start gap-3 pt-1">
                        <input type="hidden" name="sidebar_collapsed" value="0">
                        <input
                            type="checkbox"
                            name="sidebar_collapsed"
                            value="1"
                            @checked((bool) old('sidebar_collapsed', $setting->sidebar_collapsed))
                            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-600"
                        >
                        <span>
                            <span class="block text-sm font-medium text-slate-800">Barra lateral colapsada por defecto</span>
                            <span class="block text-xs text-slate-500">Muestra únicamente los íconos en escritorio para ganar espacio horizontal.</span>
                        </span>
                    </label>

                    <label class="flex items-start gap-3">
                        <input type="hidden" name="hide_balances" value="0">
                        <input
                            type="checkbox"
                            name="hide_balances"
                            value="1"
                            x-model="hideBalances"
                            @change="applyPrivacy()"
                            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-600"
                        >
                        <span>
                            <span class="block text-sm font-medium text-slate-800">Activar Modo Privacidad por defecto</span>
                            <span class="block text-xs text-slate-500">Difumina los montos y saldos en pantalla hasta que pases el cursor sobre ellos.</span>
                        </span>
                    </label>

                    <label class="flex items-start gap-3">
                        <input type="hidden" name="show_decimals" value="0">
                        <input
                            type="checkbox"
                            name="show_decimals"
                            value="1"
                            @checked((bool) old('show_decimals', $setting->show_decimals))
                            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-600"
                        >
                        <span>
                            <span class="block text-sm font-medium text-slate-800">Mostrar siempre decimales en los montos</span>
                            <span class="block text-xs text-slate-500">Muestra los centavos (ej. $ 1.200.000,00) en cuentas, dashboard, presupuestos y movimientos.</span>
                        </span>
                    </label>

                    <label class="flex items-start gap-3">
                        <input type="hidden" name="sound_effects_enabled" value="0">
                        <input
                            type="checkbox"
                            name="sound_effects_enabled"
                            value="1"
                            @checked((bool) old('sound_effects_enabled', $setting->sound_effects_enabled ?? true))
                            @change="if (window.FynanziaSound) window.FynanziaSound.setEnabled($event.target.checked)"
                            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-600"
                        >
                        <span>
                            <span class="block text-sm font-medium text-slate-800">Efectos de sonido en la interfaz</span>
                            <span class="block text-xs text-slate-500">Reproduce sonidos sutiles al hacer clic en opciones, guardar cambios y recibir notificaciones.</span>
                        </span>
                    </label>
                </div>
            </div>

            <div class="flex items-center justify-end border-t border-slate-100 pt-4">
                <button
                    type="submit"
                    class="rounded-xl bg-teal-700 px-6 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-teal-800"
                >
                    Guardar configuración
                </button>
            </div>
        </form>
    </div>

    {{-- Gestión de múltiples cuentas de usuario en Fynanzia --}}
    <section class="mt-6 grid gap-6 lg:grid-cols-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs lg:col-span-2">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-semibold text-slate-900">Cuentas de usuario</h2>
                <span class="rounded-full bg-[#e6fbf4] px-2.5 py-0.5 text-xs font-bold text-[#0a2a66]">
                    {{ $userAccounts->count() }} {{ $userAccounts->count() === 1 ? 'cuenta' : 'cuentas' }}
                </span>
            </div>
            <p class="mt-1 text-xs text-slate-500">Cada usuario tiene sus propias cuentas, movimientos, presupuestos, metas y copias de seguridad privadas.</p>

            <ul class="mt-4 divide-y divide-slate-100">
                @foreach ($userAccounts as $accUser)
                    <li class="flex items-center justify-between gap-3 py-3 text-xs">
                        <div class="min-w-0">
                            <p class="truncate font-bold text-slate-900">{{ $accUser->name }}</p>
                            <p class="truncate text-slate-500">{{ $accUser->email }} · {{ $accUser->default_currency }}</p>
                        </div>
                        @if ($accUser->id === $user->id)
                            <span class="shrink-0 rounded-full bg-emerald-50 px-2.5 py-0.5 font-semibold text-emerald-700">Sesión actual</span>
                        @else
                            <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-0.5 font-medium text-slate-600">Activa</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>

        <form method="POST" action="{{ route('settings.users.store') }}" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs lg:col-span-3 space-y-4">
            @csrf
            <div>
                <h2 class="text-base font-semibold text-slate-900">Crear nueva cuenta de usuario</h2>
                <p class="mt-1 text-xs text-slate-500">Agrega otro perfil independiente en este equipo (por ejemplo, para un familiar o negocio aparte).</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="new_user_name" class="block text-xs font-medium text-slate-700">Nombre completo</label>
                    <input id="new_user_name" name="new_user_name" type="text" value="{{ old('new_user_name') }}" required placeholder="Ej. Laura Pérez" class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-[#0a2a66] focus:outline-none">
                    @error('new_user_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="new_user_currency" class="block text-xs font-medium text-slate-700">Moneda principal</label>
                    <select id="new_user_currency" name="new_user_currency" class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-[#0a2a66] focus:outline-none">
                        <option value="COP" @selected(old('new_user_currency', 'COP') === 'COP')>COP — Peso colombiano</option>
                        <option value="USD" @selected(old('new_user_currency') === 'USD')>USD — Dólar</option>
                        <option value="EUR" @selected(old('new_user_currency') === 'EUR')>EUR — Euro</option>
                    </select>
                </div>
            </div>

            <div>
                <label for="new_user_email" class="block text-xs font-medium text-slate-700">Correo electrónico (acceso)</label>
                <input id="new_user_email" name="new_user_email" type="email" value="{{ old('new_user_email') }}" required placeholder="usuario@correo.com" class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-[#0a2a66] focus:outline-none">
                @error('new_user_email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="new_user_password" class="block text-xs font-medium text-slate-700">Contraseña (mín. 8 caracteres, letras y números)</label>
                    <input id="new_user_password" name="new_user_password" type="password" required class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-[#0a2a66] focus:outline-none">
                    @error('new_user_password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="new_user_password_confirmation" class="block text-xs font-medium text-slate-700">Confirmar contraseña</label>
                    <input id="new_user_password_confirmation" name="new_user_password_confirmation" type="password" required class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-[#0a2a66] focus:outline-none">
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="rounded-xl bg-[#0a2a66] px-5 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-[#071e4a]">
                    + Crear cuenta de usuario
                </button>
            </div>
        </form>
    </section>
@endsection
