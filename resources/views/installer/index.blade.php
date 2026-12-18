<!DOCTYPE html>
<html lang="es" class="h-full bg-[#061533]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/x-icon" href="/icons/app.ico?v=fynanzia2">
    <link rel="icon" type="image/png" href="/icons/icon-192.png?v=fynanzia2">
    <title>Instalador — Fynanzia</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full overflow-hidden bg-gradient-to-br from-[#061533] via-[#0a2a66] to-[#071e4a] p-3 font-sans text-slate-900 antialiased">
    <script>
        try { window.resizeTo(980, 680); } catch (e) {}
    </script>

    <div
        x-data='{
            step: {{ $errors->hasAny(["admin_name", "admin_email", "admin_password", "default_currency"]) ? 3 : ($errors->has("data_directory") ? 2 : 1) }},
            totalSteps: 4,
            dataDirectory: @json(old("data_directory", $defaultDataDir)),
            pickingFolder: false,
            folderFeedback: "",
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
                if (confirm("¿Seguro que deseas cancelar la instalación de Fynanzia?")) {
                    window.close();
                }
            }
        }'
        class="mx-auto flex h-full w-full flex-col overflow-hidden rounded-3xl border border-white/15 bg-white shadow-2xl"
    >
        {{-- Barra superior corporativa Fynanzia --}}
        <div class="flex shrink-0 items-center justify-between border-b border-slate-100 bg-white px-6 py-3">
            <div class="flex items-center gap-2.5">
                <img src="/icons/icon-192.png" alt="Fynanzia" class="h-8 w-8 rounded-xl bg-white p-0.5 shadow-2xs ring-1 ring-slate-200">
                <div>
                    <span class="block text-sm font-extrabold tracking-tight text-[#0a2a66]">Instalación de Fynanzia</span>
                    <span class="block text-[10px] font-medium text-slate-400">v{{ config('fynanzia.version') }} · por PulsoDigitalWeb</span>
                </div>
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

        {{-- Barra de progreso corporativa verde menta --}}
        <div class="h-1.5 w-full shrink-0 bg-slate-100">
            <div class="h-full rounded-r-full bg-gradient-to-r from-[#0a2a66] to-[#00c48c] transition-all duration-300" :style="'width: ' + ((step / totalSteps) * 100) + '%'"></div>
        </div>

        <form
            method="POST"
            action="{{ route('installer.run') }}"
            enctype="multipart/form-data"
            @submit="submitting = true"
            class="grid flex-1 md:grid-cols-12"
        >
            @csrf
            <input type="hidden" name="app_name" value="Fynanzia">
            <input type="hidden" name="db_connection" value="sqlite">
            <input type="hidden" name="accent_color" value="teal">

            {{-- Columna izquierda: Identidad corporativa Navy Fynanzia --}}
            <aside class="flex flex-col justify-between bg-[#071a3f] px-5 py-6 text-slate-200 md:col-span-4">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-widest text-[#00c48c]">Asistente Fynanzia</p>
                    <p class="mt-1 text-xs leading-relaxed text-slate-300">Te guiaremos paso a paso en menos de 1 minuto.</p>

                    <ol class="mt-5 space-y-2 text-sm">
                        @php
                            $wizardSteps = [
                                1 => ['title' => 'Bienvenida', 'desc' => 'Gracias por adquirir Fynanzia'],
                                2 => ['title' => 'Carpeta de datos', 'desc' => 'Dónde guardar tu información'],
                                3 => ['title' => 'Tu cuenta', 'desc' => 'Usuario, moneda y contraseña'],
                                4 => ['title' => 'Finalizar', 'desc' => 'Tema, ícono e instalar'],
                            ];
                        @endphp
                        @foreach ($wizardSteps as $num => $meta)
                            <li
                                @click="step = {{ $num }}"
                                class="flex cursor-pointer items-center gap-3 rounded-2xl px-3 py-2.5 transition"
                                :class="step === {{ $num }} ? 'bg-white/12 text-white shadow-2xs ring-1 ring-[#00c48c]/40' : 'text-slate-400 hover:bg-white/5'"
                            >
                                <span
                                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold"
                                    :class="step > {{ $num }} ? 'bg-[#00c48c] text-[#071a3f]' : (step === {{ $num }} ? 'bg-[#00c48c] text-[#071a3f]' : 'bg-white/10 text-slate-300')"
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

                <div class="border-t border-white/10 pt-3">
                    <p class="text-[11px] font-semibold text-white">Desarrollado por PulsoDigitalWeb</p>
                    <a href="{{ config('fynanzia.website') }}" target="_blank" rel="noopener noreferrer" class="text-[11px] text-[#00c48c] hover:underline">
                        pulsodigitalweb.com
                    </a>
                </div>
            </aside>

            {{-- Columna derecha: Contenido paso a paso --}}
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

                    {{-- PASO 1: Bienvenida animada con logo Fynanzia --}}
                    <div x-show="step === 1" class="animate-fynanzia-in space-y-5 text-center">
                        <div class="mx-auto flex flex-col items-center pt-2">
                            <div class="animate-fynanzia-float rounded-3xl border border-slate-200/80 bg-gradient-to-b from-white to-[#e6fbf4]/60 px-8 py-5 shadow-md">
                                <img src="/images/fynanzia-logo.png" alt="Fynanzia — Tu dinero, tu control, tu futuro" class="h-20 w-auto object-contain">
                            </div>

                            <span class="mt-4 inline-flex items-center gap-1.5 rounded-full bg-[#e6fbf4] px-3 py-1 text-xs font-bold text-[#0a2a66]">
                                <span class="h-2 w-2 rounded-full bg-[#00c48c]"></span>
                                Software oficial · PulsoDigitalWeb
                            </span>

                            <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-[#0a2a66]">
                                ¡Gracias por adquirir Fynanzia!
                            </h1>
                            <p class="mt-2 max-w-md text-sm leading-relaxed text-slate-600">
                                Te llevaremos paso a paso por la instalación de la aplicación para que empieces a controlar tus cuentas, gastos, ahorros y gráficos en minutos.
                            </p>
                        </div>

                        <div class="grid gap-2.5 text-left sm:grid-cols-3">
                            <div class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3">
                                <p class="text-xs font-bold text-[#0a2a66]">100% Privado</p>
                                <p class="mt-0.5 text-[11px] text-slate-600">Tus finanzas se guardan seguras en tu propio equipo.</p>
                            </div>
                            <div class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3">
                                <p class="text-xs font-bold text-[#0a2a66]">Gráficos y Metas</p>
                                <p class="mt-0.5 text-[11px] text-slate-600">Trazabilidad visual, recomendaciones y presupuestos.</p>
                            </div>
                            <div class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3">
                                <p class="text-xs font-bold text-[#0a2a66]">Actualizable</p>
                                <p class="mt-0.5 text-[11px] text-slate-600">Importa nuevas versiones desde pulsodigitalweb.com.</p>
                            </div>
                        </div>

                        <div class="rounded-2xl border px-4 py-2.5 text-xs font-semibold {{ $requirements['all_passed'] ? 'border-[#00c48c]/40 bg-[#e6fbf4] text-[#0a2a66]' : 'border-rose-200 bg-rose-50 text-rose-800' }}">
                            {{ $requirements['all_passed'] ? '✓ Tu equipo cumple todos los requisitos y está listo para instalar Fynanzia.' : '✗ Tu equipo no cumple algún requisito necesario para instalar.' }}
                        </div>
                    </div>

                    {{-- PASO 2: Carpeta de datos --}}
                    <div x-show="step === 2" x-cloak class="space-y-4">
                        <div>
                            <h2 class="text-xl font-bold tracking-tight text-[#0a2a66]">¿Dónde deseas guardar tu información?</h2>
                            <p class="mt-1 text-sm text-slate-600">
                                Elige la carpeta en tu computador donde Fynanzia guardará tus registros financieros. Puedes dejar la carpeta sugerida o elegir otra.
                            </p>
                        </div>

                        <div class="space-y-3 rounded-2xl border border-[#00c48c]/40 bg-[#e6fbf4]/40 p-4">
                            <label for="data_directory" class="block text-xs font-semibold text-[#0a2a66]">Carpeta de almacenamiento</label>
                            <div class="flex flex-col gap-2 sm:flex-row">
                                <input
                                    id="data_directory"
                                    name="data_directory"
                                    type="text"
                                    x-model="dataDirectory"
                                    required
                                    class="block w-full flex-1 rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#0a2a66] focus:outline-none"
                                >
                                <button
                                    type="button"
                                    @click="pickFolder()"
                                    :disabled="pickingFolder"
                                    class="shrink-0 rounded-xl bg-[#0a2a66] px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-[#071e4a] disabled:opacity-60"
                                >
                                    <span x-text="pickingFolder ? 'Abriendo...' : 'Elegir carpeta...'"></span>
                                </button>
                            </div>
                            <p x-show="folderFeedback" x-cloak class="text-xs font-medium text-[#0a2a66]" x-text="folderFeedback"></p>
                            <p class="text-xs text-slate-600">
                                Si la carpeta aún no existe, el instalador la creará automáticamente por ti.
                            </p>
                        </div>
                    </div>

                    {{-- PASO 3: Cuenta de acceso --}}
                    <div x-show="step === 3" x-cloak class="space-y-3.5">
                        <div>
                            <h2 class="text-xl font-bold tracking-tight text-[#0a2a66]">Crea tu usuario y contraseña</h2>
                            <p class="mt-1 text-sm text-slate-600">Con estos datos accederás de forma privada a Fynanzia en este computador.</p>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="admin_name" class="block text-xs font-medium text-slate-700">Tu nombre</label>
                                <input id="admin_name" name="admin_name" type="text" value="{{ old('admin_name') }}" required placeholder="Ej. Carlos Gómez" class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-[#0a2a66] focus:outline-none">
                            </div>
                            <div>
                                <label for="default_currency" class="block text-xs font-medium text-slate-700">Moneda principal</label>
                                <select id="default_currency" name="default_currency" class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-[#0a2a66] focus:outline-none">
                                    <option value="COP" @selected(old('default_currency', 'COP') === 'COP')>COP — Peso colombiano</option>
                                    <option value="USD" @selected(old('default_currency') === 'USD')>USD — Dólar</option>
                                    <option value="EUR" @selected(old('default_currency') === 'EUR')>EUR — Euro</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="admin_email" class="block text-xs font-medium text-slate-700">Correo electrónico (usuario de ingreso)</label>
                            <input id="admin_email" name="admin_email" type="email" value="{{ old('admin_email') }}" required placeholder="tu@correo.com" class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-[#0a2a66] focus:outline-none">
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="admin_password" class="block text-xs font-medium text-slate-700">Contraseña</label>
                                <input id="admin_password" name="admin_password" type="password" required placeholder="Mínimo 8 caracteres" class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-[#0a2a66] focus:outline-none">
                                <p class="mt-1 text-[11px] text-slate-500">Mínimo 8 caracteres, combinando letras y números.</p>
                            </div>
                            <div>
                                <label for="admin_password_confirmation" class="block text-xs font-medium text-slate-700">Confirma tu contraseña</label>
                                <input id="admin_password_confirmation" name="admin_password_confirmation" type="password" required placeholder="Repite tu contraseña" class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-[#0a2a66] focus:outline-none">
                            </div>
                        </div>
                    </div>

                    {{-- PASO 4: Tema, acceso directo con logo Fynanzia y respaldo --}}
                    <div x-show="step === 4" x-cloak class="space-y-4">
                        <div>
                            <h2 class="text-xl font-bold tracking-tight text-[#0a2a66]">Último paso: listo para instalar Fynanzia</h2>
                            <p class="mt-0.5 text-sm text-slate-600">Confirma el tema visual y el acceso directo en tu escritorio.</p>
                        </div>

                        <div>
                            <label for="theme" class="block text-xs font-medium text-slate-700">Tema visual</label>
                            <select id="theme" name="theme" class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-medium focus:border-[#0a2a66] focus:outline-none sm:max-w-xs">
                                @foreach ($themes as $themeOption)
                                    <option value="{{ $themeOption->value }}" @selected(old('theme', 'light') === $themeOption->value)>{{ $themeOption->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <label class="flex items-center gap-3.5 rounded-2xl border border-[#00c48c]/40 bg-[#e6fbf4]/50 px-4 py-3.5">
                            <input type="hidden" name="create_desktop_shortcut" value="0">
                            <input
                                type="checkbox"
                                name="create_desktop_shortcut"
                                value="1"
                                @checked((bool) old('create_desktop_shortcut', true))
                                class="h-4 w-4 rounded border-slate-300 text-[#0a2a66] focus:ring-[#0a2a66]"
                            >
                            <img src="/icons/icon-192.png" alt="Ícono Fynanzia" class="h-9 w-9 shrink-0 rounded-xl bg-white p-0.5 shadow-2xs ring-1 ring-slate-200">
                            <span>
                                <span class="block text-xs font-bold text-[#0a2a66]">Crear ícono oficial de Fynanzia en el Escritorio</span>
                                <span class="block text-[11px] text-slate-600">Abre Fynanzia con doble clic directamente desde tu escritorio.</span>
                            </span>
                        </label>

                        <div class="rounded-2xl border border-slate-200/80 bg-slate-50 px-4 py-3">
                            <label for="backup_file" class="block text-xs font-semibold text-slate-800">¿Tienes una copia de seguridad de otro computador? (opcional)</label>
                            <input id="backup_file" name="backup_file" type="file" accept=".json" class="mt-1.5 block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-[#0a2a66] file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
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
                            class="rounded-xl bg-[#0a2a66] px-5 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-[#071e4a]"
                        >
                            <span x-text="step === 1 ? 'Comenzar instalación →' : 'Siguiente →'"></span>
                        </button>

                        @if (! $isPreview)
                            <button
                                type="submit"
                                x-show="step === totalSteps"
                                x-cloak
                                :disabled="submitting || {{ $requirements['all_passed'] ? 'false' : 'true' }}"
                                class="rounded-xl bg-[#00c48c] px-6 py-2.5 text-xs font-bold text-[#071a3f] shadow-xs transition hover:bg-[#00a876] disabled:opacity-50"
                            >
                                <span x-text="submitting ? 'Instalando Fynanzia...' : 'Instalar Fynanzia ✓'"></span>
                            </button>
                        @else
                            <a
                                href="{{ route('dashboard') }}"
                                x-show="step === totalSteps"
                                x-cloak
                                class="rounded-xl bg-[#0a2a66] px-5 py-2.5 text-xs font-semibold text-white"
                            >
                                Volver al Dashboard
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </form>
    </div>

    @if ($errors->any() || session('error') || ! $requirements['all_passed'])
        <script>
            window.addEventListener('DOMContentLoaded', () => {
                setTimeout(() => {
                    if (window.FynanziaSound) window.FynanziaSound.installError();
                }, 180);
            });
        </script>
    @endif
</body>
</html>
