@extends('layouts.app')

@section('title', 'Actualizaciones — Fynanzia')
@section('header', 'Actualizaciones de Fynanzia')
@section('subheader', 'Mantén tu sistema al día importando nuevas versiones oficiales descargadas desde pulsodigitalweb.com.')

@section('content')
    <div class="space-y-6">
        {{-- Banner corporativo Fynanzia + PulsoDigitalWeb --}}
        <section class="overflow-hidden rounded-2xl border border-[#0a2a66]/20 bg-gradient-to-r from-[#071a3f] via-[#0a2a66] to-[#0d357e] p-6 text-white shadow-sm">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex items-center gap-4">
                    <div class="rounded-2xl bg-white p-2.5 shadow-sm">
                        <img src="/icons/icon-192.png" alt="Fynanzia" class="h-12 w-12 object-contain">
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg font-extrabold tracking-tight text-white">Fynanzia v{{ $currentVersion }}</h2>
                            <span class="rounded-full bg-[#00c48c] px-2.5 py-0.5 text-xs font-bold text-[#071a3f]">Versión instalada</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-200">
                            Software oficial creado por <strong>{{ $creator }}</strong> · {{ config('fynanzia.tagline') }}
                        </p>
                        <p class="mt-0.5 text-[11px] text-slate-300">
                            Las nuevas versiones con funcionalidades premium son actualizaciones de pago disponibles exclusivamente en <strong>pulsodigitalweb.com</strong>.
                        </p>
                    </div>
                </div>

                <a
                    href="{{ $updatesUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-[#00c48c] px-5 py-3 text-xs font-extrabold text-[#071a3f] shadow-sm transition hover:bg-[#00a876]"
                >
                    <span>Obtener actualizaciones en pulsodigitalweb.com</span>
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                    </svg>
                </a>
            </div>
        </section>

        <div class="grid gap-6 lg:grid-cols-5">
            {{-- Formulario de importación de paquete .zip --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs lg:col-span-3">
                <h2 class="text-base font-bold text-slate-900">Importar nueva versión (.zip)</h2>
                <p class="mt-1 text-xs leading-relaxed text-slate-600">
                    Una vez descargues tu paquete de actualización desde <a href="{{ $website }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-[#0a2a66] hover:underline">pulsodigitalweb.com</a>, súbelo aquí para instalar automáticamente las nuevas funcionalidades.
                </p>

                <div class="mt-4 rounded-xl border border-[#00c48c]/40 bg-[#e6fbf4]/60 p-3.5 text-xs text-[#0a2a66]">
                    <p class="font-bold">Actualización 100% segura para tus finanzas:</p>
                    <ul class="mt-1 list-disc space-y-0.5 pl-4 text-slate-700">
                        <li>Antes de aplicar cambios, Fynanzia guarda automáticamente una <strong>copia de seguridad</strong> de tus datos.</li>
                        <li>Tu archivo <code>.env</code> y tu base de datos personal nunca se sobrescriben.</li>
                        <li>Las migraciones de nuevas tablas se aplican automáticamente.</li>
                    </ul>
                </div>

                <form
                    method="POST"
                    action="{{ route('updates.import') }}"
                    enctype="multipart/form-data"
                    onsubmit="return confirm('¿Importar e instalar esta nueva versión de Fynanzia? Se creará una copia de seguridad automática antes de actualizar.');"
                    class="mt-5 space-y-4"
                >
                    @csrf
                    <div>
                        <label for="update_package" class="block text-xs font-semibold text-slate-700">Paquete oficial de actualización (.zip · máx. 50 MB)</label>
                        <input
                            id="update_package"
                            name="update_package"
                            type="file"
                            accept=".zip,application/zip"
                            required
                            class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2.5 text-xs text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-[#0a2a66] file:px-3.5 file:py-1.5 file:text-xs font-semibold file:text-white hover:file:bg-[#071e4a]"
                        >
                        @error('update_package')
                            <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <button
                        type="submit"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#0a2a66] px-5 py-3 text-sm font-bold text-white shadow-xs transition hover:bg-[#071e4a]"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                        </svg>
                        <span>Importar e instalar actualización</span>
                    </button>
                </form>

                {{-- Cómo funciona en 3 pasos --}}
                <div class="mt-6 border-t border-slate-100 pt-5">
                    <h3 class="text-xs font-bold uppercase tracking-wide text-slate-500">¿Cómo actualizar Fynanzia?</h3>
                    <ol class="mt-3 grid gap-3 sm:grid-cols-3 text-xs">
                        <li class="rounded-xl bg-slate-50 p-3">
                            <span class="font-bold text-[#0a2a66]">1. Descarga</span>
                            <p class="mt-1 text-slate-600">Adquiere y descarga el archivo <code>.zip</code> en <strong>pulsodigitalweb.com</strong>.</p>
                        </li>
                        <li class="rounded-xl bg-slate-50 p-3">
                            <span class="font-bold text-[#0a2a66]">2. Importa</span>
                            <p class="mt-1 text-slate-600">Selecciónalo arriba y pulsa <strong>Importar e instalar</strong>.</p>
                        </li>
                        <li class="rounded-xl bg-slate-50 p-3">
                            <span class="font-bold text-[#0a2a66]">3. Disfruta</span>
                            <p class="mt-1 text-slate-600">Fynanzia integra las nuevas funciones conservando todos tus datos.</p>
                        </li>
                    </ol>
                </div>
            </section>

            {{-- Historial de actualizaciones instaladas --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs lg:col-span-2">
                <h2 class="text-base font-bold text-slate-900">Historial de versiones</h2>
                <p class="mt-1 text-xs text-slate-500">Registro de actualizaciones aplicadas en este equipo.</p>

                @if (count($history) === 0)
                    <div class="mt-4 rounded-xl border border-dashed border-slate-200 bg-slate-50/70 p-5 text-center text-xs text-slate-500">
                        <p class="font-semibold text-slate-700">Versión base v{{ $currentVersion }}</p>
                        <p class="mt-1">Aún no has importado actualizaciones adicionales.</p>
                    </div>
                @else
                    <ul class="mt-4 divide-y divide-slate-100">
                        @foreach ($history as $entry)
                            <li class="py-3 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="rounded-full bg-[#e6fbf4] px-2.5 py-0.5 font-bold text-[#0a2a66]">v{{ $entry['version'] }}</span>
                                    <span class="text-[11px] text-slate-400">
                                        {{ \Carbon\Carbon::parse($entry['installed_at'])->format('d/m/Y H:i') }}
                                    </span>
                                </div>
                                <p class="mt-1.5 text-slate-700">{{ $entry['release_notes'] }}</p>
                                <p class="mt-1 text-[11px] text-slate-400">
                                    {{ $entry['files_updated'] }} archivo(s) actualizados
                                    @if (! empty($entry['backup_file']))
                                        · Respaldo previo guardado
                                    @endif
                                </p>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs">
                    <p class="font-bold text-slate-800">Soporte y licencias</p>
                    <p class="mt-1 text-slate-600">
                        Desarrollado por <strong>{{ $creator }}</strong>. Visita el sitio oficial para conocer nuevas versiones y módulos disponibles.
                    </p>
                    <a href="{{ $website }}" target="_blank" rel="noopener noreferrer" class="mt-2 inline-flex items-center gap-1 font-bold text-[#0a2a66] hover:underline">
                        Ir a pulsodigitalweb.com →
                    </a>
                </div>
            </section>
        </div>
    </div>
@endsection
