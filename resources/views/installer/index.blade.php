<!DOCTYPE html>
<html lang="es" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Instalador — Finanzas Personales</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full overflow-hidden bg-slate-100 p-3 font-sans text-slate-900 antialiased">
    <script>
        try { window.resizeTo(980, 660); } catch (e) {}
    </script>

    <div
        x-data='{
            step: {{ $errors->hasAny(["admin_name", "admin_email", "admin_password", "default_currency"]) ? 3 : ($errors->has("data_directory") ? 2 : 1) }},
            totalSteps: 4,
            dataDirectory: @json(old("data_directory", $defaultDataDir)),
            pickingFolder: false,
            folderFeedback: "",
            accent: @json(old("accent_color", "teal")),
            submitting: false,
            async pickFolder() {
                this.pickingFolder = true;
                this.folderFeedback = "";
                try {
                    const res = await fetch(@json(route("installer.pick-folder")), {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/json",
                            "Accept": "application/json",
                            "X-CSRF-TOKEN": document.querySelector("meta[name=csrf-token]").content
                        },
                        body: JSON.stringify({ current_path: this.dataDirectory })
                    });
                    const data = await res.json();
                    if (data.selected && data.path) {
                        this.dataDirectory = data.path;
                        this.folderFeedback = "Carpeta seleccionada correctamente.";
                    }
                } catch (e) {
                    this.folderFeedback = "Puedes escribir la ruta de la carpeta directamente.";
                } finally {
                    this.pickingFolder = false;
                }
            },
            cancelInstall() {
                if (confirm("¿Seguro que deseas cancelar la instalación de Finanzas Personales?")) {
                    window.close();
                }
            }
        }'
        class="mx-auto flex h-full w-full flex-col overflow-hidden rounded-3xl border border-slate-200/90 bg-white shadow-xl"
    >
        {{-- Barra superior limpia --}}
        <div class="flex shrink-0 items-center justify-between border-b border-slate-100 bg-white px-6 py-3">
            <div class="flex items-center gap-2.5">
                <span class="flex h-7 w-7 items-center justify-center rounded-xl bg-teal-700 text-xs font-bold text-white shadow-2xs">FP</span>
                <span class="text-sm font-semibold tracking-tight text-slate-800">Instalación de Finanzas Personales</span>
            </div>
            <div class="flex items-center gap-2">
                @if ($isPreview)
                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800">Vista previa</span>
                @endif
                <button
                    type="button"
                    @click="cancelInstall()"
                    class="rounded-xl px-3 py-1 text-xs font-medium text-slate-500 transition hover:bg-rose-50 hover:text-rose-700"
                >
                    Cancelar
                </button>
            </div>
        </div>

        {{-- Barra de progreso sutil --}}
        <div class="h-1 w-full shrink-0 bg-slate-100">
            <div class="h-full rounded-r-full bg-teal-600 transition-all duration-300" :style="'width: ' + ((step / totalSteps) * 100) + '%'"></div>
        </div>

        <form
            method="POST"
            action="{{ route('installer.run') }}"
            enctype="multipart/form-data"
            @submit="submitting = true"
            class="grid flex-1 md:grid-cols-12"
        >
            @csrf
            <input type="hidden" name="app_name" value="Finanzas Personales">
            <input type="hidden" name="db_connection" value="sqlite">

            {{-- Columna izquierda: Pasos del Asistente --}}
            <aside class="flex flex-col justify-between bg-slate-900 px-5 py-6 text-slate-200 md:col-span-4">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-widest text-teal-400">Asistente de instalación</p>
                    <p class="mt-1 text-xs leading-relaxed text-slate-400">Configura tu aplicación personal en 4 pasos sencillos.</p>

                    <ol class="mt-5 space-y-2 text-sm">
                        @php
                            $wizardSteps = [
                                1 => ['title' => 'Bienvenida', 'desc' => 'Qué incluye el programa'],
                                2 => ['title' => 'Carpeta de datos', 'desc' => 'Dónde guardar tu información'],
                                3 => ['title' => 'Tu cuenta', 'desc' => 'Usuario, moneda y contraseña'],
                                4 => ['title' => 'Estilo y finalizar', 'desc' => 'Color, ícono e instalar'],
                            ];
                        @endphp
                        @foreach ($wizardSteps as $num => $meta)
                            <li
                                @click="step = {{ $num }}"
                                class="flex cursor-pointer items-center gap-3 rounded-2xl px-3 py-2.5 transition"
                                :class="step === {{ $num }} ? 'bg-slate-800/90 text-white shadow-2xs' : 'text-slate-400 hover:bg-slate-800/40'"
                            >
                                <span
                                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                                    :class="step > {{ $num }} ? 'bg-emerald-500 text-white' : (step === {{ $num }} ? 'bg-teal-600 text-white' : 'bg-slate-800 text-slate-400')"
                                >
                                    <span x-show="step <= {{ $num }}">{{ $num }}</span>
                                    <span x-show="step > {{ $num }}" x-cloak>&#10003;</span>
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-xs font-semibold" :class="step === {{ $num }} ? 'text-white' : 'text-slate-300'">{{ $meta['title'] }}</p>
                                    <p class="truncate text-[11px] text-slate-400">{{ $meta['desc'] }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>

                <p class="text-[11px] text-slate-500">100% privado · Tus datos viven en tu equipo</p>
            </aside>

            {{-- Columna derecha: Contenido equilibrado y sin scroll --}}
            <div class="flex flex-col justify-between px-7 py-6 md:col-span-8">
                <div>
                    <x-flash-messages />

                    @if ($errors->any())
                        <div class="mb-3 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-xs text-rose-800">
                            <p class="font-semibold">Revisa estos campos antes de continuar:</p>
                            <ul class="mt-1 list-disc pl-4">
                                @foreach ($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- PASO 1: Bienvenida --}}
                    <div x-show="step === 1" class="space-y-4">
                        <div>
                            <h1 class="text-xl font-bold tracking-tight text-slate-900">¡Bienvenido a Finanzas Personales!</h1>
                            <p class="mt-1.5 text-sm leading-relaxed text-slate-600">
                                Organiza tus finanzas de forma clara, privada y sin pagos mensuales. Toda tu información permanece segura en tu propio computador.
                            </p>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3.5">
                                <p class="text-xs font-bold text-slate-900">Cuentas, ingresos y gastos</p>
                                <p class="mt-1 text-xs leading-relaxed text-slate-600">Controla efectivo, bancos, billeteras digitales y tarjetas en un solo lugar.</p>
                            </div>
                            <div class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3.5">
                                <p class="text-xs font-bold text-slate-900">Presupuestos y metas</p>
                                <p class="mt-1 text-xs leading-relaxed text-slate-600">Recibe avisos antes de exceder tus gastos y sigue tus metas de ahorro.</p>
                            </div>
                            <div class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3.5">
                                <p class="text-xs font-bold text-slate-900">Pagos fijos y calendario</p>
                                <p class="mt-1 text-xs leading-relaxed text-slate-600">Programa facturas, suscripciones o festividades con avisos en Google Calendar.</p>
                            </div>
                            <div class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3.5">
                                <p class="text-xs font-bold text-slate-900">Respaldos y reportes Excel</p>
                                <p class="mt-1 text-xs leading-relaxed text-slate-600">Lleva tus datos a otro computador o descarga copias en Excel y Google Drive.</p>
                            </div>
                        </div>

                        <div class="rounded-2xl border px-4 py-2.5 text-xs font-semibold {{ $requirements['all_passed'] ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-rose-200 bg-rose-50 text-rose-800' }}">
                            {{ $requirements['all_passed'] ? '✓ Tu equipo es compatible y está listo para instalar.' : '✗ Tu equipo no cumple algún requisito necesario para instalar.' }}
                        </div>
                    </div>

                    {{-- PASO 2: Carpeta de datos --}}
                    <div x-show="step === 2" x-cloak class="space-y-4">
                        <div>
                            <h2 class="text-xl font-bold tracking-tight text-slate-900">¿Dónde deseas guardar tu información?</h2>
                            <p class="mt-1 text-sm text-slate-600">
                                Elige la carpeta en tu computador donde se guardarán tus registros financieros. Puedes dejar la carpeta sugerida o elegir otra.
                            </p>
                        </div>

                        <div class="space-y-3 rounded-2xl border border-teal-200/80 bg-teal-50/40 p-4">
                            <label for="data_directory" class="block text-xs font-semibold text-slate-800">Carpeta de almacenamiento</label>
                            <div class="flex flex-col gap-2 sm:flex-row">
                                <input
                                    id="data_directory"
                                    name="data_directory"
                                    type="text"
                                    x-model="dataDirectory"
                                    required
                                    class="block w-full flex-1 rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                                >
                                <button
                                    type="button"
                                    @click="pickFolder()"
                                    :disabled="pickingFolder"
                                    class="shrink-0 rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-slate-800 disabled:opacity-60"
                                >
                                    <span x-text="pickingFolder ? 'Abriendo...' : 'Elegir carpeta...'"></span>
                                </button>
                            </div>
                            <p x-show="folderFeedback" x-cloak class="text-xs font-medium text-teal-700" x-text="folderFeedback"></p>
                            <p class="text-xs text-slate-600">
                                Si la carpeta aún no existe, el instalador la creará automáticamente por ti.
                            </p>
                        </div>
                    </div>

                    {{-- PASO 3: Cuenta de acceso --}}
                    <div x-show="step === 3" x-cloak class="space-y-3.5">
                        <div>
                            <h2 class="text-xl font-bold tracking-tight text-slate-900">Crea tu usuario y contraseña</h2>
                            <p class="mt-1 text-sm text-slate-600">Con estos datos accederás de forma privada a tus finanzas en este computador.</p>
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
                                <label for="admin_password" class="block text-xs font-medium text-slate-700">Contraseña</label>
                                <input id="admin_password" name="admin_password" type="password" required placeholder="Mínimo 8 caracteres" class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-teal-600 focus:outline-none">
                                <p class="mt-1 text-[11px] text-slate-500">Mínimo 8 caracteres, combinando letras y números.</p>
                            </div>
                            <div>
                                <label for="admin_password_confirmation" class="block text-xs font-medium text-slate-700">Confirma tu contraseña</label>
                                <input id="admin_password_confirmation" name="admin_password_confirmation" type="password" required placeholder="Repite tu contraseña" class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-teal-600 focus:outline-none">
                            </div>
                        </div>
                    </div>

                    {{-- PASO 4: Estilo, acceso directo y respaldo (compacto, cero scroll) --}}
                    <div x-show="step === 4" x-cloak class="space-y-3.5">
                        <div>
                            <h2 class="text-xl font-bold tracking-tight text-slate-900">Último paso: personaliza tu aplicación</h2>
                            <p class="mt-0.5 text-sm text-slate-600">Elige tu apariencia favorita y confirma las opciones finales.</p>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-3">
                            <div>
                                <label for="theme" class="block text-xs font-medium text-slate-700">Tema visual</label>
                                <select id="theme" name="theme" class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-medium focus:border-teal-600 focus:outline-none">
                                    @foreach ($themes as $themeOption)
                                        <option value="{{ $themeOption->value }}" @selected(old('theme', 'light') === $themeOption->value)>{{ $themeOption->label() }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="sm:col-span-2">
                                <span class="block text-xs font-medium text-slate-700">Color principal</span>
                                <div class="mt-1 flex flex-wrap gap-1.5">
                                    @foreach ($accentColors as $color)
                                        <label
                                            @click="accent = '{{ $color->value }}'"
                                            :class="accent === '{{ $color->value }}' ? 'border-slate-900 bg-slate-50 ring-2 ring-slate-900/20' : 'border-slate-200 hover:bg-slate-50'"
                                            class="flex cursor-pointer items-center gap-1.5 rounded-xl border px-2.5 py-1.5 text-[11px] font-medium transition"
                                        >
                                            <input type="radio" name="accent_color" value="{{ $color->value }}" x-model="accent" class="sr-only">
                                            <span class="h-3.5 w-3.5 shrink-0 rounded-full" style="background-color: {{ $color->swatchHex() }}"></span>
                                            <span>{{ $color->label() }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <label class="flex items-center gap-3 rounded-2xl border border-teal-200/80 bg-teal-50/50 px-4 py-3">
                            <input type="hidden" name="create_desktop_shortcut" value="0">
                            <input
                                type="checkbox"
                                name="create_desktop_shortcut"
                                value="1"
                                @checked((bool) old('create_desktop_shortcut', true))
                                class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-600"
                            >
                            <span>
                                <span class="block text-xs font-semibold text-slate-900">Crear ícono de acceso directo en el Escritorio</span>
                                <span class="block text-[11px] text-slate-600">Abre Finanzas Personales con doble clic directamente desde tu escritorio.</span>
                            </span>
                        </label>

                        <div class="rounded-2xl border border-slate-200/80 bg-slate-50 px-4 py-3">
                            <label for="backup_file" class="block text-xs font-semibold text-slate-800">¿Tienes una copia de seguridad de otro computador? (opcional)</label>
                            <input id="backup_file" name="backup_file" type="file" accept=".json" class="mt-1.5 block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-teal-50 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-teal-700">
                        </div>
                    </div>
                </div>

                {{-- Barra inferior de navegación --}}
                <div class="flex items-center justify-between border-t border-slate-100 pt-4">
                    <button
                        type="button"
                        x-show="step > 1"
                        x-cloak
                        @click="step--"
                        class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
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
                                <span x-text="submitting ? 'Instalando...' : 'Instalar ahora ✓'"></span>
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
