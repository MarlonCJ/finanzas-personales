@extends('layouts.app')

@section('title', 'Copias de seguridad — '.config('fynanzia.name', 'Fynanzia'))
@section('header', 'Copias de seguridad')
@section('subheader', 'Guarda y restaura tus finanzas en 1 clic, de forma sencilla y sin configuraciones técnicas.')

@section('content')
    @php
        $latestBackup = $localBackups[0] ?? null;
        $lastBackupDate = $lastLocalBackupAt ?? ($latestBackup['modified_at'] ?? null);
        $isBackupFresh = $lastBackupDate !== null && $lastBackupDate->gt(now()->subDays(7));
    @endphp

    {{-- Panel 1: Respaldo en 1 clic --}}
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
                        <h2 class="text-base font-semibold text-slate-900">Estado de tus copias</h2>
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
                            Aún no has guardado una copia. Pulsa «Guardar copia ahora» para proteger tu información.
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
                        Descargar copia (.json)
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

    {{-- Panel 2: Configuración de copias automáticas y manuales --}}
    <section
        x-data="{
            backupDir: @js($localBackupDir),
            autoEnabled: {{ $autoBackupEnabled ? 'true' : 'false' }},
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
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Configurar copias automáticas y manuales</h2>
                <p class="mt-0.5 text-xs text-slate-500">
                    Elige si deseas respaldos automáticos programados o solo copias manuales, y selecciona la carpeta donde se guardan (PC, USB, OneDrive, Google Drive o Dropbox).
                </p>
            </div>
            @if ($autoBackupEnabled && $nextAutoBackupAt !== null)
                <span class="rounded-full bg-[#e6fbf4] px-3 py-1 text-xs font-semibold text-[#0a2a66]">
                    Próxima automática: {{ $nextAutoBackupAt->isPast() ? 'Al abrir / hoy' : $nextAutoBackupAt->format('d/m/Y H:i') }}
                </span>
            @else
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                    Modo solo manual
                </span>
            @endif
        </div>

        <form method="POST" action="{{ route('integrations.local-backup.settings') }}" class="space-y-5">
            @csrf

            {{-- Selector de modo: Automático + Manual vs Solo Manual --}}
            <div class="grid gap-3 sm:grid-cols-2">
                <label
                    @click="autoEnabled = true"
                    :class="autoEnabled ? 'border-[#0a2a66] bg-[#e6fbf4]/50 ring-2 ring-[#0a2a66]/15' : 'border-slate-200 hover:bg-slate-50'"
                    class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition"
                >
                    <input
                        type="radio"
                        name="auto_backup_enabled"
                        value="1"
                        @checked($autoBackupEnabled)
                        class="mt-0.5 h-4 w-4 border-slate-300 text-[#0a2a66] focus:ring-[#0a2a66]"
                    >
                    <div>
                        <span class="block text-sm font-bold text-slate-900">Automático y manual</span>
                        <span class="mt-0.5 block text-xs text-slate-600">Fynanzia crea copias automáticamente según tu frecuencia y también puedes guardar una manual cuando quieras.</span>
                    </div>
                </label>

                <label
                    @click="autoEnabled = false"
                    :class="!autoEnabled ? 'border-[#0a2a66] bg-slate-50 ring-2 ring-[#0a2a66]/15' : 'border-slate-200 hover:bg-slate-50'"
                    class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition"
                >
                    <input
                        type="radio"
                        name="auto_backup_enabled"
                        value="0"
                        @checked(! $autoBackupEnabled)
                        class="mt-0.5 h-4 w-4 border-slate-300 text-[#0a2a66] focus:ring-[#0a2a66]"
                    >
                    <div>
                        <span class="block text-sm font-bold text-slate-900">Solo manual</span>
                        <span class="mt-0.5 block text-xs text-slate-600">Desactiva las copias automáticas; únicamente se guardarán copias cuando pulses «Guardar copia ahora».</span>
                    </div>
                </label>
            </div>

            {{-- Frecuencia y Retención (visibles cuando Automático está activo) --}}
            <div x-show="autoEnabled" x-cloak class="grid gap-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4 sm:grid-cols-2">
                <div>
                    <label for="auto_backup_frequency" class="block text-xs font-semibold text-slate-700">¿Cada cuánto hacer copia automática?</label>
                    <select
                        id="auto_backup_frequency"
                        name="auto_backup_frequency"
                        class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#0a2a66] focus:outline-none"
                    >
                        @foreach ($backupFrequencyOptions as $freqKey => $freqLabel)
                            <option value="{{ $freqKey }}" @selected($autoBackupFrequency === $freqKey)>{{ $freqLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="auto_backup_retention" class="block text-xs font-semibold text-slate-700">Cantidad de copias a conservar</label>
                    <select
                        id="auto_backup_retention"
                        name="auto_backup_retention"
                        class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#0a2a66] focus:outline-none"
                    >
                        @foreach ([5 => 'Últimas 5 copias', 10 => 'Últimas 10 copias (recomendado)', 20 => 'Últimas 20 copias', 30 => 'Últimas 30 copias'] as $retVal => $retLabel)
                            <option value="{{ $retVal }}" @selected($autoBackupRetention === $retVal)>{{ $retLabel }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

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
                    <span class="text-xs font-medium text-slate-500">Carpetas detectadas en tu equipo:</span>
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
                    class="rounded-xl bg-teal-700 px-4 py-2 text-xs font-semibold text-white transition hover:bg-teal-800"
                >
                    Guardar cambios
                </button>
            </div>
        </form>
    </section>

    {{-- Panel 3: Copias recientes y Restauración en 1 clic --}}
    <section class="grid gap-6 lg:grid-cols-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs lg:col-span-3">
            <div class="mb-4 flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Copias recientes</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Recupera tus datos en cualquier momento con 1 clic.</p>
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
                {{-- Selector rápido (select) para elegir qué copia restaurar --}}
                <form
                    method="POST"
                    action="{{ route('integrations.local-backup.restore') }}"
                    onsubmit="return confirm('¿Restaurar tus finanzas con la copia seleccionada? Tus datos actuales serán reemplazados.');"
                    class="mb-4 rounded-xl border border-[#00c48c]/40 bg-[#e6fbf4]/40 p-3.5"
                >
                    @csrf
                    <label for="restore_backup_select" class="block text-xs font-bold text-[#0a2a66]">Restaurar copia desde el historial</label>
                    <div class="mt-2 flex flex-col gap-2 sm:flex-row">
                        <select
                            id="restore_backup_select"
                            name="file_name"
                            required
                            class="min-w-0 flex-1 rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-900 focus:border-[#0a2a66] focus:outline-none"
                        >
                            @foreach ($localBackups as $item)
                                <option value="{{ $item['file_name'] }}">
                                    {{ $item['modified_at']->format('d/m/Y H:i') }} · {{ $item['is_auto'] ? 'Automática' : 'Manual' }} · {{ number_format($item['size_bytes'] / 1024, 1) }} KB ({{ $item['file_name'] }})
                                </option>
                            @endforeach
                        </select>
                        <button
                            type="submit"
                            class="shrink-0 rounded-xl bg-[#0a2a66] px-4 py-2 text-xs font-bold text-white shadow-2xs transition hover:bg-[#071e4a]"
                        >
                            Restaurar seleccionada
                        </button>
                    </div>
                </form>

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
                                    action="{{ route('integrations.local-backup.destroy') }}"
                                    onsubmit="return confirm('¿Seguro que deseas eliminar permanentemente esta copia de seguridad? Esta acción no se puede deshacer.');"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="file_name" value="{{ $item['file_name'] }}">
                                    <button
                                        type="submit"
                                        class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 font-semibold text-rose-700 transition hover:bg-rose-100"
                                    >
                                        Eliminar
                                    </button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs lg:col-span-2">
            <h2 class="text-base font-semibold text-slate-900">Restaurar desde otro dispositivo</h2>
            <p class="mt-1 text-xs leading-relaxed text-slate-500">
                ¿Tienes un archivo <code>.json</code> guardado en tu celular, en una memoria USB o en otro computador? Selecciónalo aquí para recuperar todas tus cuentas, movimientos, presupuestos y metas.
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
                    class="block w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-xs text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-teal-700 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-teal-800"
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
@endsection
