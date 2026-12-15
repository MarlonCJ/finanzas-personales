<!DOCTYPE html>
<html lang="es" class="h-full bg-slate-900">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Instalador — Finanzas Personales</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900 p-4 font-sans text-slate-900 antialiased sm:flex sm:items-center sm:justify-center sm:p-8">
    <div
        x-data='{
            step: 1,
            totalSteps: 4,
            dbConnection: @json(old("db_connection", "sqlite")),
            showAdvancedDb: false,
            accent: @json(old("accent_color", "teal")),
            submitting: false
        }'
        class="mx-auto w-full max-w-4xl overflow-hidden rounded-2xl border border-slate-700/60 bg-white shadow-2xl"
    >
        {{-- Barra superior estilo instalador de escritorio --}}
        <div class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-5 py-3">
            <div class="flex items-center gap-2.5">
                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-teal-700 text-xs font-bold text-white">FP</span>
                <span class="text-sm font-bold text-slate-900">Instalación de Finanzas Personales</span>
            </div>
            <div class="flex items-center gap-2">
                <span class="rounded-full bg-slate-200 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700">
                    {{ $osFamily }}
                </span>
                @if ($isPreview)
                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800">Vista previa</span>
                @endif
            </div>
        </div>

        {{-- Barra de progreso --}}
        <div class="h-1.5 w-full bg-slate-100">
            <div class="h-full bg-teal-600 transition-all duration-300" :style="'width: ' + ((step / totalSteps) * 100) + '%'"></div>
        </div>

        <form
            method="POST"
            action="{{ route('installer.run') }}"
            enctype="multipart/form-data"
            @submit="submitting = true"
            class="grid md:grid-cols-12"
        >
            @csrf

            {{-- Columna izquierda: Pasos del Asistente --}}
            <aside class="border-b border-slate-200 bg-slate-900 p-6 text-slate-200 md:col-span-4 md:border-r md:border-b-0">
                <p class="text-xs font-semibold uppercase tracking-wider text-teal-400">Asistente de instalación</p>
                <p class="mt-1 text-xs text-slate-400">Sigue estos 4 pasos sencillos para dejar tu aplicación lista en tu equipo.</p>

                <ol class="mt-6 space-y-3 text-sm">
                    @php
                        $wizardSteps = [
                            1 => ['title' => 'Bienvenida', 'desc' => 'Qué incluye el programa'],
                            2 => ['title' => 'Dónde guardar datos', 'desc' => 'Carpeta de almacenamiento'],
                            3 => ['title' => 'Tu cuenta de acceso', 'desc' => 'Usuario, moneda y contraseña'],
                            4 => ['title' => 'Estilo y finalizar', 'desc' => 'Color, tema o copia previa'],
                        ];
                    @endphp
                    @foreach ($wizardSteps as $num => $meta)
                        <li
                            @click="step = {{ $num }}"
                            class="flex cursor-pointer items-start gap-3 rounded-xl p-2.5 transition"
                            :class="step === {{ $num }} ? 'bg-slate-800 text-white' : 'text-slate-400 hover:bg-slate-800/50'"
                        >
                            <span
                                class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                                :class="step > {{ $num }} ? 'bg-emerald-500 text-white' : (step === {{ $num }} ? 'bg-teal-600 text-white' : 'bg-slate-700 text-slate-300')"
                            >
                                <span x-show="step <= {{ $num }}">{{ $num }}</span>
                                <span x-show="step > {{ $num }}" x-cloak>&#10003;</span>
                            </span>
                            <div>
                                <p class="text-xs font-semibold" :class="step === {{ $num }} ? 'text-white' : 'text-slate-300'">{{ $meta['title'] }}</p>
                                <p class="text-[11px] text-slate-400">{{ $meta['desc'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </aside>

            {{-- Columna derecha: Contenido de cada paso --}}
            <div class="flex flex-col justify-between p-6 md:col-span-8">
                <div>
                    <x-flash-messages />

                    @if ($errors->any())
                        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-800">
                            <p class="font-semibold">Revisa los siguientes datos antes de continuar:</p>
                            <ul class="mt-1 list-disc pl-4">
                                @foreach ($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- PASO 1: Bienvenida y Descripción del Software --}}
                    <div x-show="step === 1" class="space-y-4">
                        <div>
                            <h1 class="text-xl font-bold text-slate-900">¡Bienvenido a Finanzas Personales!</h1>
                            <p class="mt-1.5 text-sm leading-relaxed text-slate-600">
                                <strong>Finanzas Personales</strong> es tu centro privado para controlar tu dinero de forma clara, segura y sin depender de suscripciones externas. Toda tu información vive en tu propio equipo.
                            </p>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5">
                                <p class="text-xs font-bold text-slate-900">Cuentas, ingresos y gastos</p>
                                <p class="mt-1 text-xs text-slate-600">Lleva el saldo exacto de tu efectivo, bancos, billeteras digitales y tarjetas de crédito.</p>
                            </div>
                            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5">
                                <p class="text-xs font-bold text-slate-900">Presupuestos y metas</p>
                                <p class="mt-1 text-xs text-slate-600">Recibe alertas antes de pasarte del presupuesto y haz seguimiento a tus metas de ahorro.</p>
                            </div>
                            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5">
                                <p class="text-xs font-bold text-slate-900">Pagos recurrentes y calendario</p>
                                <p class="mt-1 text-xs text-slate-600">Programa suscripciones, facturas o festividades con recordatorios en Google Calendar.</p>
                            </div>
                            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5">
                                <p class="text-xs font-bold text-slate-900">Copias de seguridad portátiles</p>
                                <p class="mt-1 text-xs text-slate-600">Respalda y restaura todo tu historial en tu PC, USB, Excel o Google Drive en un clic.</p>
                            </div>
                        </div>

                        <div class="flex items-center justify-between rounded-xl border px-4 py-2.5 text-xs {{ $requirements['all_passed'] ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-rose-200 bg-rose-50 text-rose-800' }}">
                            <span class="font-semibold">
                                {{ $requirements['all_passed'] ? '✓ Tu equipo está listo para instalar Finanzas Personales.' : '✗ Faltan algunos requisitos en tu equipo.' }}
                            </span>
                            <span>PHP {{ PHP_VERSION }}</span>
                        </div>
                    </div>

                    {{-- PASO 2: Dónde guardar los datos --}}
                    <div x-show="step === 2" x-cloak class="space-y-4">
                        <div>
                            <h2 class="text-xl font-bold text-slate-900">¿Dónde deseas guardar tus datos?</h2>
                            <p class="mt-1 text-sm text-slate-600">
                                Elige la carpeta en tu computador donde se guardará tu base de datos personal. No necesitas instalar nada adicional.
                            </p>
                        </div>

                        <input type="hidden" name="app_name" value="{{ old('app_name', 'Finanzas Personales') }}">
                        <input type="hidden" name="db_connection" :value="dbConnection">

                        <div x-show="dbConnection === 'sqlite'" class="space-y-3 rounded-xl border border-teal-200 bg-teal-50/40 p-4">
                            <div>
                                <label for="data_directory" class="block text-xs font-semibold text-slate-800">Carpeta de almacenamiento de datos</label>
                                <input
                                    id="data_directory"
                                    name="data_directory"
                                    type="text"
                                    value="{{ old('data_directory', $defaultDataDir) }}"
                                    class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                                >
                                <p class="mt-1.5 text-xs text-slate-600">
                                    Si la carpeta no existe, el instalador la creará automáticamente y guardará ahí tu archivo seguro <code>finanzas.sqlite</code>.
                                </p>
                            </div>
                        </div>

                        {{-- Opción discreta para usuarios avanzados (MySQL) --}}
                        <div class="pt-1">
                            <button
                                type="button"
                                @click="showAdvancedDb = !showAdvancedDb; dbConnection = showAdvancedDb ? 'mysql' : 'sqlite'"
                                class="text-xs font-medium text-slate-500 underline hover:text-slate-800"
                            >
                                <span x-text="showAdvancedDb ? 'Volver al modo automático sencillo (Recomendado)' : 'Opciones avanzadas: usar servidor MySQL propio'"></span>
                            </button>

                            <div x-show="showAdvancedDb" x-cloak class="mt-3 grid gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:grid-cols-2">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700">Host</label>
                                    <input name="db_host" value="{{ old('db_host', '127.0.0.1') }}" type="text" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700">Puerto</label>
                                    <input name="db_port" value="{{ old('db_port', '3306') }}" type="number" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700">Base de datos</label>
                                    <input name="db_database" value="{{ old('db_database', 'finanzas') }}" type="text" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700">Usuario</label>
                                    <input name="db_username" value="{{ old('db_username', 'root') }}" type="text" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-medium text-slate-700">Contraseña</label>
                                    <input name="db_password" type="password" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- PASO 3: Cuenta de acceso --}}
                    <div x-show="step === 3" x-cloak class="space-y-4">
                        <div>
                            <h2 class="text-xl font-bold text-slate-900">Crea tu usuario y contraseña</h2>
                            <p class="mt-1 text-sm text-slate-600">Con estos datos entrarás de forma privada a tus finanzas en este equipo.</p>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="admin_name" class="block text-xs font-medium text-slate-700">Tu nombre</label>
                                <input id="admin_name" name="admin_name" type="text" value="{{ old('admin_name') }}" required placeholder="Ej. Carlos Gómez" class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-teal-600 focus:outline-none">
                            </div>
                            <div>
                                <label for="default_currency" class="block text-xs font-medium text-slate-700">Moneda principal</label>
                                <select id="default_currency" name="default_currency" class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-teal-600 focus:outline-none">
                                    <option value="COP" @selected(old('default_currency', 'COP') === 'COP')>COP — Peso colombiano</option>
                                    <option value="USD" @selected(old('default_currency') === 'USD')>USD — Dólar</option>
                                    <option value="EUR" @selected(old('default_currency') === 'EUR')>EUR — Euro</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="admin_email" class="block text-xs font-medium text-slate-700">Correo electrónico (usuario de ingreso)</label>
                            <input id="admin_email" name="admin_email" type="email" value="{{ old('admin_email') }}" required placeholder="tu@correo.com" class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-teal-600 focus:outline-none">
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="admin_password" class="block text-xs font-medium text-slate-700">Contraseña (mín. 8 caracteres, letras y números)</label>
                                <input id="admin_password" name="admin_password" type="password" required class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-teal-600 focus:outline-none">
                            </div>
                            <div>
                                <label for="admin_password_confirmation" class="block text-xs font-medium text-slate-700">Repite tu contraseña</label>
                                <input id="admin_password_confirmation" name="admin_password_confirmation" type="password" required class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-teal-600 focus:outline-none">
                            </div>
                        </div>
                    </div>

                    {{-- PASO 4: Estilo y Respaldo Opcional --}}
                    <div x-show="step === 4" x-cloak class="space-y-4">
                        <div>
                            <h2 class="text-xl font-bold text-slate-900">Último paso: elige tu estilo</h2>
                            <p class="mt-1 text-sm text-slate-600">Personaliza cómo se verá la aplicación. Si ya tenías una copia de seguridad de otro PC, puedes cargarla aquí.</p>
                        </div>

                        <div>
                            <label for="theme" class="block text-xs font-medium text-slate-700">Tema visual</label>
                            <select id="theme" name="theme" class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-teal-600 focus:outline-none sm:max-w-xs">
                                @foreach ($themes as $themeOption)
                                    <option value="{{ $themeOption->value }}" @selected(old('theme', 'light') === $themeOption->value)>{{ $themeOption->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <span class="block text-xs font-medium text-slate-700">Color principal</span>
                            <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-4">
                                @foreach ($accentColors as $color)
                                    <label
                                        @click="accent = '{{ $color->value }}'"
                                        :class="accent === '{{ $color->value }}' ? 'border-slate-900 bg-slate-50 ring-2 ring-slate-900/20' : 'border-slate-200'"
                                        class="flex cursor-pointer items-center gap-2 rounded-xl border p-2 text-xs font-medium"
                                    >
                                        <input type="radio" name="accent_color" value="{{ $color->value }}" x-model="accent" class="sr-only">
                                        <span class="h-4 w-4 shrink-0 rounded-full" style="background-color: {{ $color->swatchHex() }}"></span>
                                        <span class="truncate">{{ $color->label() }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <label for="backup_file" class="block text-xs font-semibold text-slate-800">¿Tienes una copia de seguridad previa? (opcional)</label>
                            <input id="backup_file" name="backup_file" type="file" accept=".json" class="mt-2 block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-teal-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-teal-700">
                            <p class="mt-1 text-[11px] text-slate-500">Si cargas tu archivo <code>.json</code>, restauraremos todas tus cuentas y movimientos automáticamente.</p>
                        </div>
                    </div>
                </div>

                {{-- Barra inferior de navegación --}}
                <div class="mt-8 flex items-center justify-between border-t border-slate-200 pt-4">
                    <button
                        type="button"
                        x-show="step > 1"
                        x-cloak
                        @click="step--"
                        class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        &larr; Anterior
                    </button>
                    <div x-show="step === 1"></div>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            x-show="step < totalSteps"
                            @click="step++"
                            class="rounded-xl bg-teal-700 px-5 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-teal-800"
                        >
                            Siguiente &rarr;
                        </button>

                        @if (! $isPreview)
                            <button
                                type="submit"
                                x-show="step === totalSteps"
                                x-cloak
                                :disabled="submitting || {{ $requirements['all_passed'] ? 'false' : 'true' }}"
                                class="rounded-xl bg-emerald-600 px-6 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-emerald-700 disabled:opacity-50"
                            >
                                <span x-text="submitting ? 'Instalando...' : 'Instalar y comenzar ✓'"></span>
                            </button>
                        @else
                            <a
                                href="{{ route('dashboard') }}"
                                x-show="step === totalSteps"
                                x-cloak
                                class="rounded-xl bg-slate-900 px-5 py-2.5 text-xs font-semibold text-white"
                            >
                                Volver al Dashboard
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </form>
    </div>
</body>
</html>
