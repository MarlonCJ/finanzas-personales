@extends('layouts.app')

@section('title', 'Copias de seguridad — '.config('app.name'))
@section('header', 'Copias de seguridad')
@section('subheader', 'Guarda y restaura tus finanzas en 1 clic, sin configuraciones técnicas ni cuentas externas.')

@section('content')
    @php
        $isConnected = $integration !== null && $integration->is_connected;
        $latestBackup = $localBackups[0] ?? null;
        $lastBackupDate = $lastLocalBackupAt ?? ($latestBackup['modified_at'] ?? null);
        $isBackupFresh = $lastBackupDate !== null && $lastBackupDate->gt(now()->subDays(7));
    @endphp

    {{-- Panel Principal: Respaldo en 1 clic (cero configuración) --}}
    <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3.5">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl {{ $isBackupFresh ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                    </svg>
                </span>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base font-semibold text-slate-900">Tus datos financieros</h2>
                        @if ($isBackupFresh)
                            <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Protegido</span>
                        @else
                            <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700">Recomendado hacer copia</span>
                        @endif
                    </div>
                    <p class="mt-0.5 text-xs text-slate-500">
                        @if ($lastBackupDate !== null)
                            Última copia guardada: <strong class="text-slate-700">{{ $lastBackupDate->format('d/m/Y H:i') }}</strong>
                            ({{ $lastBackupDate->diffForHumans() }})
                        @else
                            Aún no se ha guardado ninguna copia en tu equipo. Pulsa «Guardar copia ahora» para proteger tus datos.
                        @endif
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <form method="POST" action="{{ route('integrations.local-backup.create') }}">
                    @csrf
                    <button
                        type="submit"
                        class="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-teal-800"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                        Guardar copia ahora
                    </button>
                </form>

                <form method="POST" action="{{ route('integrations.state.download') }}">
                    @csrf
                    <button
                        type="submit"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                        </svg>
                        Descargar archivo (.json)
                    </button>
                </form>

                <form method="POST" action="{{ route('integrations.backups.excel') }}">
                    @csrf
                    <button
                        type="submit"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                        </svg>
                        Exportar a Excel (.xlsx)
                    </button>
                </form>
            </div>
        </div>
    </section>

    {{-- Panel 2: Respaldo automático en carpeta (nube sin configurar Google Cloud) --}}
    <section
        x-data="{
            backupDir: @js($localBackupDir),
            picking: false,
            pickMessage: '',
            async pickFolder() {
                this.picking = true;
                this.pickMessage = '';
                try {
                    const res = await fetch(@js(route('integrations.local-backup.pick-folder')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': @js(csrf_token()),
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ current_path: this.backupDir })
                    });
                    const data = await res.json();
                    if (data.selected && data.path) {
                        this.backupDir = data.path;
                        this.pickMessage = 'Carpeta seleccionada. Pulsa «Guardar cambios» para aplicarla.';
                    } else if (data.message) {
                        this.pickMessage = data.message;
                    }
                } catch (e) {
                    this.pickMessage = 'No se pudo abrir el selector de carpetas.';
                } finally {
                    this.picking = false;
                }
            }
        }"
        class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs"
    >
        <div class="mb-4">
            <h2 class="text-base font-semibold text-slate-900">Respaldo automático en carpeta (PC o Nube sin configuraciones)</h2>
            <p class="mt-0.5 text-xs text-slate-500">
                La aplicación guarda automáticamente una copia diaria y conserva las últimas 10.
                Si eliges tu carpeta de <strong>OneDrive, Google Drive de escritorio, Dropbox o una USB</strong>, tus copias se sincronizan solas sin crear credenciales técnicas.
            </p>
        </div>

        <form method="POST" action="{{ route('integrations.local-backup.settings') }}" class="space-y-4">
            @csrf

            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3">
                <input
                    type="checkbox"
                    name="auto_backup_enabled"
                    value="1"
                    @checked($autoBackupEnabled)
                    class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-600"
                >
                <div>
                    <span class="block text-sm font-medium text-slate-800">Activar copia automática diaria</span>
                    <span class="block text-xs text-slate-500">Cada día que abras la aplicación se guardará una copia de seguridad en segundo plano.</span>
                </div>
            </label>

            <div>
                <label for="local_backup_directory" class="block text-xs font-medium text-slate-700">Carpeta donde se guardan tus copias</label>
                <div class="mt-1.5 flex flex-wrap gap-2">
                    <input
                        id="local_backup_directory"
                        name="local_backup_directory"
                        type="text"
                        x-model="backupDir"
                        placeholder="{{ $defaultLocalBackupDir }}"
                        class="min-w-0 flex-1 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                    >
                    <button
                        type="button"
                        @click="pickFolder()"
                        :disabled="picking"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 disabled:opacity-50"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12.75V12A2.25 2.25 0 0 1 4.5 9.75h15A2.25 2.25 0 0 1 21.75 12v.75m-8.69-6.44-2.12-2.12a1.5 1.5 0 0 0-1.061-.44H4.5A2.25 2.25 0 0 0 2.25 6v12a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9a2.25 2.25 0 0 0-2.25-2.25h-5.379a1.5 1.5 0 0 1-1.06-.44Z" />
                        </svg>
                        <span x-text="picking ? 'Abriendo...' : 'Elegir carpeta...'"></span>
                    </button>
                </div>
                <p x-show="pickMessage" x-text="pickMessage" x-cloak class="mt-1.5 text-xs text-teal-700"></p>
            </div>

            @if (count($cloudSyncFolders) > 0)
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-medium text-slate-500">Carpetas en la nube detectadas en tu equipo:</span>
                    @foreach ($cloudSyncFolders as $folder)
                        <button
                            type="button"
                            @click="backupDir = @js($folder['path']); pickMessage = 'Seleccionada carpeta de ' + @js($folder['label']) + '. Pulsa «Guardar cambios».'"
                            class="inline-flex items-center gap-1.5 rounded-full border border-teal-200 bg-teal-50 px-3 py-1 text-xs font-semibold text-teal-700 transition hover:bg-teal-100"
                        >
                            <span>{{ $folder['label'] }}</span>
                        </button>
                    @endforeach
                    <button
                        type="button"
                        @click="backupDir = @js($defaultLocalBackupDir); pickMessage = 'Restaurada carpeta local predeterminada. Pulsa «Guardar cambios».'"
                        class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-medium text-slate-600 transition hover:bg-slate-100"
                    >
                        Carpeta local predeterminada
                    </button>
                </div>
            @endif

            <div class="flex justify-end">
                <button
                    type="submit"
                    class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white transition hover:bg-slate-800"
                >
                    Guardar cambios
                </button>
            </div>
        </form>
    </section>

    {{-- Panel 3: Copias recientes y Restauración en 1 clic --}}
    <section class="mb-6 grid gap-6 lg:grid-cols-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs lg:col-span-3">
            <div class="mb-4 flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Copias recientes en tu carpeta</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Restaura cualquier punto anterior con 1 clic.</p>
                </div>
                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600">
                    {{ count($localBackups) }} {{ count($localBackups) === 1 ? 'copia' : 'copias' }}
                </span>
            </div>

            @if (count($localBackups) === 0)
                <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 p-6 text-center text-xs text-slate-500">
                    Todavía no hay copias en esta carpeta. Pulsa <strong>«Guardar copia ahora»</strong> arriba para crear la primera.
                </div>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($localBackups as $item)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3 text-xs">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <p class="truncate font-semibold text-slate-900">{{ $item['modified_at']->format('d/m/Y H:i') }}</p>
                                    <span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $item['is_auto'] ? 'bg-slate-100 text-slate-600' : 'bg-teal-50 text-teal-700' }}">
                                        {{ $item['is_auto'] ? 'Automática' : 'Manual' }}
                                    </span>
                                </div>
                                <p class="mt-0.5 truncate text-slate-500">
                                    {{ $item['file_name'] }} · {{ number_format($item['size_bytes'] / 1024, 1) }} KB
                                </p>
                            </div>
                            <div class="flex shrink-0 items-center gap-2">
                                <a
                                    href="{{ route('integrations.local-backup.download', ['fileName' => $item['file_name']]) }}"
                                    class="rounded-lg border border-slate-200 px-2.5 py-1.5 font-semibold text-slate-700 transition hover:bg-slate-50"
                                >
                                    Descargar
                                </a>
                                <form
                                    method="POST"
                                    action="{{ route('integrations.local-backup.restore') }}"
                                    onsubmit="return confirm('¿Restaurar tus finanzas al estado de esta copia? Se reemplazarán los datos actuales.');"
                                >
                                    @csrf
                                    <input type="hidden" name="file_name" value="{{ $item['file_name'] }}">
                                    <button
                                        type="submit"
                                        class="rounded-lg bg-teal-50 px-2.5 py-1.5 font-semibold text-teal-700 transition hover:bg-teal-100"
                                    >
                                        Restaurar
                                    </button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs lg:col-span-2">
            <h2 class="text-base font-semibold text-slate-900">Restaurar desde otro equipo</h2>
            <p class="mt-1 text-xs text-slate-500">
                ¿Tienes un archivo <code>.json</code> guardado en una USB o en otro computador? Selecciónalo aquí para recuperar todas tus cuentas y movimientos.
            </p>

            <form
                method="POST"
                action="{{ route('integrations.state.restore-local') }}"
                enctype="multipart/form-data"
                onsubmit="return confirm('¿Restaurar este archivo de copia de seguridad? Tus datos actuales serán reemplazados.');"
                class="mt-4 space-y-3"
            >
                @csrf
                <input
                    type="file"
                    name="backup_file"
                    accept=".json,application/json,text/plain"
                    required
                    class="block w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-xs text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-900 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-slate-800"
                >
                @error('backup_file')
                    <p class="text-xs text-rose-600">{{ $message }}</p>
                @enderror
                <button
                    type="submit"
                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-800 transition hover:bg-slate-50"
                >
                    Restaurar archivo seleccionado
                </button>
            </form>
        </div>
    </section>

    {{-- Opciones avanzadas colapsables (Google Calendar, Drive API y Acceso Móvil) --}}
    <div x-data="{ showAdvanced: {{ ($isConnected || $remoteSearchPerformed) ? 'true' : 'false' }} }" class="space-y-6">
        <button
            type="button"
            @click="showAdvanced = !showAdvanced"
            class="flex w-full items-center justify-between rounded-2xl border border-slate-200 bg-white px-6 py-4 text-left shadow-2xs transition hover:bg-slate-50"
        >
            <div>
                <span class="block text-sm font-semibold text-slate-800">Opciones avanzadas (Google Calendar, Google Drive API y acceso desde celular)</span>
                <span class="mt-0.5 block text-xs text-slate-500">
                    Opcional. Solo necesario si deseas sincronizar eventos con Google Calendar o conectar Google Drive directamente por API.
                </span>
            </div>
            <svg
                class="h-5 w-5 shrink-0 text-slate-400 transition-transform"
                :class="showAdvanced ? 'rotate-180' : ''"
                fill="none"
                viewBox="0 0 24 24"
                stroke-width="2"
                stroke="currentColor"
            >
                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
            </svg>
        </button>

        <div x-show="showAdvanced" x-cloak class="space-y-6">
    {{-- Panel 1: Estado de conexión OAuth 2.0 y Credenciales desde el panel web --}}
    <section
        x-data="{
            showConfig: {{ $isConfigured ? 'false' : 'true' }},
            copiedUri: false,
            copyUri() {
                navigator.clipboard.writeText(@js($redirectUri));
                this.copiedUri = true;
                setTimeout(() => this.copiedUri = false, 2000);
            }
        }"
        class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs"
    >
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $isConnected ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 0 0 8.716-6.747M12 21a9.004 9.004 0 0 1-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 0 1 7.843 4.582M12 3a8.997 8.997 0 0 0-7.843 4.582m15.686 0A11.953 11.953 0 0 1 12 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0 1 21 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0 1 12 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 0 1 3 12c0-1.605.42-3.113 1.157-4.418" />
                    </svg>
                </span>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base font-semibold text-slate-900">Cuenta de Google (Calendar + Drive)</h2>
                        @if ($isConnected)
                            <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">Conectada</span>
                        @elseif ($isConfigured)
                            <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700">Lista para conectar</span>
                        @else
                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600">Pendiente de configurar</span>
                        @endif
                    </div>
                    <p class="mt-0.5 text-xs text-slate-500">
                        @if ($isConnected)
                            Conectada como <strong class="text-slate-800">{{ $integration->google_email ?? 'Cuenta Google' }}</strong> · Carpeta Drive: <strong>{{ $integration->drive_folder_name }}</strong>
                        @else
                            Configura tus credenciales directamente desde este panel (se guardan cifradas en tu base de datos local, sin editar archivos técnicos).
                        @endif
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    @click="showConfig = !showConfig"
                    class="rounded-xl border border-slate-300 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                >
                    <span x-text="showConfig ? 'Ocultar configuración' : 'Configurar conexión Google'"></span>
                </button>

                @if ($isConnected)
                    <form method="POST" action="{{ route('integrations.google.disconnect') }}" onsubmit="return confirm('¿Desconectar tu cuenta de Google y revocar los tokens?');">
                        @csrf
                        <button type="submit" class="rounded-xl border border-rose-200 px-4 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50">
                            Desconectar Google
                        </button>
                    </form>
                @elseif ($isConfigured)
                    <a
                        href="{{ route('integrations.google.connect') }}"
                        class="rounded-xl bg-teal-700 px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-teal-800"
                    >
                        Conectar con Google
                    </a>
                @endif
            </div>
        </div>

        {{-- Formulario de configuración de credenciales desde el panel + mini-guía --}}
        <div x-show="showConfig" x-cloak class="mt-5 grid gap-5 border-t border-slate-100 pt-5 lg:grid-cols-2">
            <form method="POST" action="{{ route('integrations.google.credentials') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="client_id" class="block text-xs font-medium text-slate-700">Google Client ID</label>
                    <input
                        id="client_id"
                        name="client_id"
                        type="text"
                        value="{{ old('client_id', $integration?->custom_client_id ?? '') }}"
                        required
                        placeholder="123456789-xxxxx.apps.googleusercontent.com"
                        class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                    >
                    @error('client_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="client_secret" class="block text-xs font-medium text-slate-700">Google Client Secret</label>
                    <input
                        id="client_secret"
                        name="client_secret"
                        type="password"
                        autocomplete="new-password"
                        placeholder="{{ filled($integration?->custom_client_secret) ? 'Guardado cifrado (déjalo vacío para mantenerlo)' : 'GOCSPX-xxxxxxxxxxxx' }}"
                        class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                    >
                    @error('client_secret') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="drive_folder_name" class="block text-xs font-medium text-slate-700">Carpeta en Google Drive</label>
                        <input
                            id="drive_folder_name"
                            name="drive_folder_name"
                            type="text"
                            value="{{ old('drive_folder_name', $integration?->drive_folder_name ?? 'Finanzas Personales Backups') }}"
                            required
                            class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                        >
                        @error('drive_folder_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="calendar_id" class="block text-xs font-medium text-slate-700">ID de Calendario</label>
                        <input
                            id="calendar_id"
                            name="calendar_id"
                            type="text"
                            value="{{ old('calendar_id', $integration?->calendar_id ?? 'primary') }}"
                            required
                            class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                        >
                        @error('calendar_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <button type="submit" class="rounded-xl bg-slate-900 px-5 py-2.5 text-xs font-semibold text-white transition hover:bg-slate-800">
                    Guardar credenciales cifradas
                </button>
            </form>

            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs text-slate-700">
                <p class="font-semibold text-slate-900">¿Cómo obtener tu Client ID y Secret gratis en 2 minutos?</p>
                <ol class="mt-2 list-decimal space-y-1.5 pl-5">
                    <li>Entra a <strong>console.cloud.google.com</strong> y crea un proyecto personal.</li>
                    <li>En <strong>APIs y servicios → Biblioteca</strong>, activa <strong>Google Calendar API</strong> y <strong>Google Drive API</strong>.</li>
                    <li>En <strong>Pantalla de consentimiento OAuth</strong> (Externo), agrega tu propio Gmail como usuario de prueba.</li>
                    <li>En <strong>Credenciales → Crear credenciales → ID de cliente de OAuth (Aplicación web)</strong>, pega esta URI de redireccionamiento autorizada:</li>
                </ol>

                <div class="mt-2.5 flex items-center gap-2">
                    <code class="flex-1 truncate rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 font-mono text-[11px] text-slate-900">{{ $redirectUri }}</code>
                    <button
                        type="button"
                        @click="copyUri()"
                        class="shrink-0 rounded-lg bg-teal-50 px-2.5 py-1.5 text-[11px] font-semibold text-teal-700 hover:bg-teal-100"
                    >
                        <span x-text="copiedUri ? '¡Copiada!' : 'Copiar URI'"></span>
                    </button>
                </div>

                <p class="mt-2.5 text-[11px] text-slate-500">
                    Pega el <strong>Client ID</strong> y <strong>Client Secret</strong> en el formulario de la izquierda, pulsa <strong>Guardar credenciales cifradas</strong> y luego haz clic en <strong>Conectar con Google</strong>.
                </p>
            </div>
        </div>
    </section>

    {{-- Panel 1.5: Copia de Seguridad Completa y Restauración (Portabilidad Local y Google Drive) --}}
    <section class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
        <div class="mb-5">
            <h2 class="text-base font-semibold text-slate-900">Copia de Seguridad Completa y Restauración (Portabilidad)</h2>
            <p class="mt-1 text-xs text-slate-500">
                Guarda o restaura todo el estado de tu aplicación (cuentas, categorías, movimientos, presupuestos, recurrentes, metas y preferencias) en este o en cualquier otro computador.
            </p>
        </div>

        <div class="grid gap-5 lg:grid-cols-2">
            {{-- Alternativa Local (.json) --}}
            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-4">
                <div>
                    <h3 class="text-sm font-semibold text-slate-900">1. Copia de seguridad en tu PC / USB (.json)</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Descarga tu estado completo verificado con firma SHA-256 o carga un respaldo previo.</p>
                </div>

                <form method="POST" action="{{ route('integrations.state.download') }}">
                    @csrf
                    <button type="submit" class="w-full rounded-xl bg-teal-700 px-4 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-teal-800">
                        Descargar copia completa (.json)
                    </button>
                </form>

                <form
                    method="POST"
                    action="{{ route('integrations.state.restore-local') }}"
                    enctype="multipart/form-data"
                    onsubmit="return confirm('¿Restaurar desde este archivo? Se reemplazará el estado financiero actual de tu usuario con los datos de la copia de seguridad.');"
                    class="space-y-2.5 border-t border-slate-200 pt-3.5"
                >
                    @csrf
                    <label for="backup_file" class="block text-xs font-medium text-slate-700">Cargar y restaurar archivo local (.json)</label>
                    <input
                        id="backup_file"
                        name="backup_file"
                        type="file"
                        accept=".json"
                        required
                        class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-200 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-slate-800 hover:file:bg-slate-300"
                    >
                    @error('backup_file') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                    <button type="submit" class="w-full rounded-xl border border-amber-300 bg-amber-50 px-4 py-2 text-xs font-semibold text-amber-900 transition hover:bg-amber-100">
                        Restaurar estado desde archivo local
                    </button>
                </form>
            </div>

            {{-- Alternativa en la Nube (Google Drive) --}}
            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900">2. Sincronización remota y respaldo en Google Drive</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Actualiza tus movimientos entre PC, Android y iPhone descargando o subiendo tu estado en un clic.</p>
                    </div>
                    @if ($integration?->last_drive_sync_at)
                        <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                            Sync: {{ $integration->last_drive_sync_at->diffForHumans() }}
                        </span>
                    @endif
                </div>

                <div class="grid gap-2.5 sm:grid-cols-2">
                    <form
                        method="POST"
                        action="{{ route('integrations.sync.pull-latest') }}"
                        onsubmit="return confirm('¿Descargar la copia más reciente desde Google Drive y actualizar tus movimientos en este dispositivo?');"
                    >
                        @csrf
                        <button
                            type="submit"
                            @disabled(! $isConnected)
                            class="w-full rounded-xl px-4 py-2.5 text-xs font-semibold text-white shadow-xs transition {{ $isConnected ? 'bg-teal-700 hover:bg-teal-800' : 'cursor-not-allowed bg-slate-400' }}"
                        >
                            Actualizar desde Drive (última copia)
                        </button>
                    </form>

                    <form method="POST" action="{{ route('integrations.state.upload-drive') }}">
                        @csrf
                        <button
                            type="submit"
                            @disabled(! $isConnected)
                            class="w-full rounded-xl px-4 py-2.5 text-xs font-semibold text-white shadow-xs transition {{ $isConnected ? 'bg-slate-900 hover:bg-slate-800' : 'cursor-not-allowed bg-slate-400' }}"
                        >
                            Subir mis cambios a Drive
                        </button>
                    </form>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 pt-3">
                    <form method="POST" action="{{ route('integrations.sync.toggle') }}" class="flex items-center gap-2.5">
                        @csrf
                        <input type="hidden" name="remote_sync_enabled" value="{{ ($integration?->remote_sync_enabled ?? true) ? '0' : '1' }}">
                        <button
                            type="submit"
                            @disabled(! $isConnected)
                            class="inline-flex items-center gap-2 rounded-lg border px-3 py-1.5 text-xs font-semibold transition {{ $isConnected ? 'border-slate-300 bg-white text-slate-700 hover:bg-slate-100' : 'cursor-not-allowed border-slate-200 bg-slate-100 text-slate-400' }}"
                        >
                            <span class="h-2.5 w-2.5 rounded-full {{ ($integration?->remote_sync_enabled ?? true) && $isConnected ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                            {{ ($integration?->remote_sync_enabled ?? true) ? 'Alerta al iniciar sesión: Activa' : 'Alerta al iniciar sesión: Inactiva' }}
                        </button>
                    </form>

                    <a
                        href="{{ $isConnected ? route('integrations.index', ['buscar_drive' => 1]) : '#' }}"
                        class="inline-flex items-center justify-center rounded-lg border px-3 py-1.5 text-xs font-semibold transition {{ $isConnected ? 'border-slate-300 bg-white text-slate-700 hover:bg-slate-100' : 'pointer-events-none border-slate-200 bg-slate-100 text-slate-400' }}"
                    >
                        Ver y descargar copias en Drive
                    </a>
                </div>

                @if ($remoteError)
                    <p class="rounded-lg bg-rose-50 px-3 py-2 text-xs text-rose-700">{{ $remoteError }}</p>
                @endif

                @if ($remoteSearchPerformed)
                    <div class="border-t border-slate-200 pt-3">
                        <p class="mb-2 text-xs font-semibold text-slate-700">Copias encontradas en tu Google Drive:</p>
                        @if (empty($remoteStateBackups))
                            <p class="text-xs text-slate-500">No se encontraron copias de seguridad (.json) en tu carpeta de Google Drive.</p>
                        @else
                            <ul class="divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white">
                                @foreach ($remoteStateBackups as $file)
                                    <li class="flex flex-wrap items-center justify-between gap-2 px-3 py-2 text-xs">
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate font-semibold text-slate-900">{{ $file['name'] }}</p>
                                            <p class="text-[11px] text-slate-500">{{ number_format($file['size'] / 1024, 1) }} KB</p>
                                        </div>
                                        <div class="flex shrink-0 items-center gap-1.5">
                                            <a
                                                href="{{ route('integrations.state.download-drive', ['googleFileId' => $file['id']]) }}"
                                                class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                            >
                                                Descargar (.json)
                                            </a>
                                            <form
                                                method="POST"
                                                action="{{ route('integrations.state.restore-drive') }}"
                                                onsubmit="return confirm('¿Actualizar este dispositivo con la copia de Google Drive? Se reemplazará el estado financiero local actual.');"
                                            >
                                                @csrf
                                                <input type="hidden" name="google_file_id" value="{{ $file['id'] }}">
                                                <button type="submit" class="rounded-lg bg-teal-50 px-2.5 py-1 text-xs font-semibold text-teal-700 hover:bg-teal-100">
                                                    Actualizar aquí
                                                </button>
                                            </form>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- Panel 1.8: Acceso e instalación en Móviles (Android e iPhone) --}}
    <section
        x-data="{
            copiedMobileUrl: false,
            copyMobileUrl() {
                navigator.clipboard.writeText(@js($mobileAccessUrl));
                this.copiedMobileUrl = true;
                setTimeout(() => this.copiedMobileUrl = false, 2000);
            }
        }"
        class="mb-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs"
    >
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Instalar y usar en Android o iPhone</h2>
                <p class="mt-1 text-xs text-slate-500">
                    Usa Finanzas Personales como aplicación en tu celular y sincroniza tus movimientos con tu PC a través de Google Drive.
                </p>
            </div>
            <span class="rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-700">Android · iPhone (iOS)</span>
        </div>

        <div class="mb-4 flex flex-wrap items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3">
            <span class="text-xs font-medium text-slate-600">Dirección para abrir desde tu celular (misma red Wi-Fi):</span>
            <code class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 font-mono text-xs font-semibold text-slate-900">{{ $mobileAccessUrl }}</code>
            <button
                type="button"
                @click="copyMobileUrl()"
                class="rounded-lg bg-teal-700 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-teal-800"
            >
                <span x-text="copiedMobileUrl ? '¡Enlace copiado!' : 'Copiar enlace'"></span>
            </button>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 text-xs text-slate-700">
                <p class="font-semibold text-slate-900">En Android (Chrome / Edge)</p>
                <ol class="mt-2 list-decimal space-y-1.5 pl-4">
                    <li>Conecta tu celular al mismo Wi-Fi que tu PC (o abre tu dirección web remota) y entra al enlace de arriba.</li>
                    <li>Inicia sesión con tu usuario y contraseña.</li>
                    <li>Toca el menú <strong>⋮</strong> (arriba a la derecha) y elige <strong>Instalar aplicación</strong> o <strong>Añadir a pantalla de inicio</strong>.</li>
                    <li>Se creará el ícono de Finanzas Personales en tu celular como una app nativa.</li>
                </ol>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 text-xs text-slate-700">
                <p class="font-semibold text-slate-900">En iPhone / iPad (Safari)</p>
                <ol class="mt-2 list-decimal space-y-1.5 pl-4">
                    <li>Abre <strong>Safari</strong> en tu iPhone y entra al enlace de arriba.</li>
                    <li>Inicia sesión con tu usuario y contraseña.</li>
                    <li>Toca el botón <strong>Compartir</strong> (cuadro con flecha hacia arriba en la barra inferior).</li>
                    <li>Selecciona <strong>Agregar a inicio</strong> y pulsa <strong>Agregar</strong>.</li>
                </ol>
            </div>
        </div>
    </section>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Panel 2: Google Calendar — Eventos de gastos y festividades --}}
        <section class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Google Calendar — Gastos y Festividades</h2>
                <p class="mt-1 text-xs text-slate-500">Programa festividades (Navidad, cumpleaños, viajes) o pagos futuros con recordatorio automático en tu calendario.</p>
            </div>

            <form method="POST" action="{{ route('integrations.events.store') }}" class="space-y-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                @csrf

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="title" class="block text-xs font-medium text-slate-700">Nombre del evento / festividad</label>
                        <input
                            id="title"
                            name="title"
                            type="text"
                            value="{{ old('title') }}"
                            required
                            placeholder="Ej. Regalos Navidad, Impuesto Predial"
                            class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                        >
                        @error('title') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="event_type" class="block text-xs font-medium text-slate-700">Tipo</label>
                        <select id="event_type" name="event_type" required class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none">
                            @foreach ($eventTypes as $et)
                                <option value="{{ $et->value }}" @selected(old('event_type', 'festivity') === $et->value)>{{ $et->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <label for="estimated_amount" class="block text-xs font-medium text-slate-700">Monto estimado</label>
                        <input
                            id="estimated_amount"
                            name="estimated_amount"
                            type="number"
                            step="0.01"
                            min="0.01"
                            value="{{ old('estimated_amount') }}"
                            required
                            placeholder="300000.00"
                            class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                        >
                        @error('estimated_amount') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="event_date" class="block text-xs font-medium text-slate-700">Fecha del evento</label>
                        <input
                            id="event_date"
                            name="event_date"
                            type="date"
                            value="{{ old('event_date', now()->addDays(7)->toDateString()) }}"
                            required
                            class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                        >
                        @error('event_date') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="reminder_days_before" class="block text-xs font-medium text-slate-700">Avisar (días antes)</label>
                        <input
                            id="reminder_days_before"
                            name="reminder_days_before"
                            type="number"
                            min="0"
                            max="30"
                            value="{{ old('reminder_days_before', 3) }}"
                            required
                            class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                        >
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="category_id" class="block text-xs font-medium text-slate-700">Categoría (opcional)</label>
                        <select id="category_id" name="category_id" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none">
                            <option value="">Ninguna</option>
                            @foreach ($expenseCategories as $cat)
                                <option value="{{ $cat->id }}" @selected((string) old('category_id') === (string) $cat->id)>{{ $cat->full_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="account_id" class="block text-xs font-medium text-slate-700">Cuenta prevista (opcional)</label>
                        <select id="account_id" name="account_id" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none">
                            <option value="">Ninguna</option>
                            @foreach ($accounts as $acc)
                                <option value="{{ $acc->id }}" @selected((string) old('account_id') === (string) $acc->id)>{{ $acc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="notes" class="block text-xs font-medium text-slate-700">Notas (opcional)</label>
                    <input
                        id="notes"
                        name="notes"
                        type="text"
                        value="{{ old('notes') }}"
                        placeholder="Detalles para el recordatorio..."
                        class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                    >
                </div>

                <button type="submit" class="w-full rounded-xl bg-teal-700 px-4 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-teal-800">
                    {{ $isConnected ? 'Programar y sincronizar en Google Calendar' : 'Guardar evento de gasto planeado' }}
                </button>
            </form>

            {{-- Listado de eventos programados --}}
            @if ($events->isEmpty())
                <p class="py-4 text-center text-xs text-slate-500">No has programado eventos de gastos o festividades aún.</p>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($events as $event)
                        <li class="py-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-semibold text-sm text-slate-900">{{ $event->title }}</span>
                                        <span class="rounded-md px-2 py-0.5 text-[11px] font-medium ring-1 ring-inset {{ $event->event_type->badgeClasses() }}">
                                            {{ $event->event_type->label() }}
                                        </span>
                                    </div>
                                    <p class="mt-1 text-xs text-slate-500">
                                        {{ $event->event_date->format('d/m/Y') }} ·
                                        <strong class="text-slate-800">{{ \App\Support\Money::format((string) $event->estimated_amount, $event->currency) }}</strong>
                                        · Aviso {{ $event->reminder_days_before }}d antes
                                    </p>
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    @if ($event->google_event_link)
                                        <a href="{{ $event->google_event_link }}" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">
                                            Ver en Calendar
                                        </a>
                                    @elseif ($isConnected)
                                        <form method="POST" action="{{ route('integrations.events.sync', $event) }}">
                                            @csrf
                                            <button type="submit" class="rounded-lg bg-teal-50 px-2.5 py-1 text-xs font-semibold text-teal-700 hover:bg-teal-100">
                                                Sincronizar
                                            </button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('integrations.events.destroy', $event) }}" onsubmit="return confirm('¿Eliminar este evento?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-800">Eliminar</button>
                                    </form>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Panel 3: Google Drive — Backups en Excel (.xlsx) --}}
        <section class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Google Drive — Backups en Excel (.xlsx)</h2>
                <p class="mt-1 text-xs text-slate-500">
                    Genera un libro Excel profesional con <strong>4 hojas organizadas</strong> (Resumen, Movimientos, Cuentas y Presupuestos/Metas) y súbelo a Google Drive o descárgalo localmente.
                </p>
            </div>

            <form method="POST" class="space-y-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                @csrf
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="date_from" class="block text-xs font-medium text-slate-700">Desde (opcional)</label>
                        <input
                            id="date_from"
                            name="date_from"
                            type="date"
                            value="{{ old('date_from') }}"
                            class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                        >
                    </div>
                    <div>
                        <label for="date_to" class="block text-xs font-medium text-slate-700">Hasta (opcional)</label>
                        <input
                            id="date_to"
                            name="date_to"
                            type="date"
                            value="{{ old('date_to') }}"
                            class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                        >
                        @error('date_to') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
                <p class="text-[11px] text-slate-500">Si dejas las fechas vacías, el backup incluirá todo tu historial completo de movimientos.</p>

                <div class="grid gap-2.5 sm:grid-cols-2">
                    <button
                        type="submit"
                        formaction="{{ route('integrations.backups.drive') }}"
                        @disabled(! $isConnected)
                        class="rounded-xl px-4 py-2.5 text-xs font-semibold text-white shadow-xs transition {{ $isConnected ? 'bg-teal-700 hover:bg-teal-800' : 'cursor-not-allowed bg-slate-400' }}"
                    >
                        Subir backup a Google Drive
                    </button>

                    <button
                        type="submit"
                        formaction="{{ route('integrations.backups.excel') }}"
                        class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 shadow-2xs transition hover:bg-slate-50"
                    >
                        Descargar Excel (.xlsx) local
                    </button>
                </div>
            </form>

            {{-- Historial de backups en Drive --}}
            <div>
                <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Historial de backups en Drive</h3>
                @if ($backups->isEmpty())
                    <p class="py-5 text-center text-xs text-slate-500">Aún no has subido backups a Google Drive.</p>
                @else
                    <ul class="mt-2 divide-y divide-slate-100">
                        @foreach ($backups as $backup)
                            <li class="flex items-center justify-between gap-3 py-3 text-xs">
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-slate-900">{{ $backup->file_name }}</p>
                                    <p class="text-slate-500">
                                        {{ $backup->created_at->format('d/m/Y H:i') }} ·
                                        {{ $backup->transactions_count }} mov. ·
                                        {{ number_format($backup->file_size_bytes / 1024, 1) }} KB
                                    </p>
                                </div>
                                <div class="shrink-0">
                                    @if ($backup->status === 'completed' && $backup->google_web_view_link)
                                        <a href="{{ $backup->google_web_view_link }}" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-teal-50 px-2.5 py-1 font-semibold text-teal-700 hover:bg-teal-100">
                                            Abrir en Drive
                                        </a>
                                    @else
                                        <span class="rounded-lg bg-rose-50 px-2 py-1 font-semibold text-rose-700">Error</span>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </section>
    </div>
        </div>
    </div>
@endsection
