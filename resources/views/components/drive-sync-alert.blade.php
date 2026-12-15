@php
    $showPrompt = (bool) session('show_drive_sync_prompt', false);
    $driveIntegration = $showPrompt ? auth()->user()?->googleIntegration : null;
    $canSyncFromDrive = $showPrompt
        && $driveIntegration !== null
        && $driveIntegration->is_connected
        && $driveIntegration->remote_sync_enabled;
@endphp

@if ($canSyncFromDrive)
    <div
        x-data="{ syncing: false }"
        class="mb-6 rounded-2xl border border-teal-200 bg-gradient-to-r from-teal-50 via-white to-sky-50 p-4 shadow-xs sm:p-5"
        role="alert"
    >
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-start gap-3.5">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-teal-600 text-white shadow-xs">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                </span>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-sm font-bold text-slate-900 sm:text-base">Actualiza tu base de datos</h2>
                        <span class="rounded-full bg-teal-100 px-2.5 py-0.5 text-[11px] font-semibold text-teal-800">
                            Sincronización remota activa
                        </span>
                    </div>
                    <p class="mt-1 text-xs leading-relaxed text-slate-600 sm:text-sm">
                        Si registraste movimientos desde otro computador o desde tu celular, conéctate a Google Drive ahora para traer los últimos cambios automáticamente.
                    </p>
                    @if ($driveIntegration->last_drive_sync_at)
                        <p class="mt-1 text-[11px] text-slate-500">
                            Última sincronización en este dispositivo: <strong>{{ $driveIntegration->last_drive_sync_at->diffForHumans() }}</strong>
                        </p>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 sm:shrink-0">
                <form
                    method="POST"
                    action="{{ route('integrations.sync.pull-latest') }}"
                    @submit="syncing = true"
                >
                    @csrf
                    <button
                        type="submit"
                        :disabled="syncing"
                        class="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-xs font-semibold text-white shadow-xs transition hover:bg-teal-800 disabled:cursor-wait disabled:opacity-70"
                    >
                        <svg :class="syncing ? 'animate-spin' : ''" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                        </svg>
                        <span x-text="syncing ? 'Sincronizando con Drive...' : 'Sincronizar con Drive'"></span>
                    </button>
                </form>

                <form method="POST" action="{{ route('integrations.sync.dismiss-prompt') }}">
                    @csrf
                    <button
                        type="submit"
                        class="rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                    >
                        Más tarde
                    </button>
                </form>
            </div>
        </div>
    </div>
@endif
