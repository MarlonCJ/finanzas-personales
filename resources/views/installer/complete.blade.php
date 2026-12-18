<!DOCTYPE html>
<html lang="es" class="h-full bg-slate-900">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Instalación Completada — Fynanzia</title>
    <link rel="icon" type="image/x-icon" href="/icons/app.ico?v=fynanzia2">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full bg-gradient-to-br from-[#061533] via-[#0a2a66] to-[#071e4a] p-4 font-sans text-slate-900 antialiased sm:flex sm:items-center sm:justify-center">
    <div class="animate-fynanzia-in mx-auto w-full max-w-xl overflow-hidden rounded-3xl border border-white/15 bg-white shadow-2xl">
        <div class="h-2 w-full bg-gradient-to-r from-[#0a2a66] to-[#00c48c]"></div>

        <div class="p-8 text-center">
            <img src="/images/fynanzia-logo.png" alt="Fynanzia" class="mx-auto mb-4 h-14 w-auto object-contain">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-[#e6fbf4] text-[#00c48c]">
                <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke-width="2.4" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                </svg>
            </div>

            <h1 class="mt-4 text-2xl font-extrabold text-[#0a2a66]">¡Instalación completada satisfactoriamente!</h1>
            <p class="mt-2 text-sm text-slate-600">
                Bienvenido, <strong>{{ $summary['user_name'] }}</strong>. <strong>Fynanzia</strong> ya quedó instalado y configurado en tu equipo.
            </p>

            <div class="mt-6 space-y-2 rounded-xl border border-slate-200 bg-slate-50 p-4 text-left text-xs text-slate-700">
                <div class="flex justify-between gap-2">
                    <span class="text-slate-500">Usuario de acceso:</span>
                    <span class="font-semibold text-slate-900">{{ $summary['user_email'] }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-slate-500">Carpeta de datos:</span>
                    <span class="truncate font-semibold text-slate-900">{{ $summary['data_directory'] }}</span>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-slate-500">Acceso directo en Escritorio:</span>
                    <span class="font-semibold {{ $summary['desktop_shortcut'] ? 'text-emerald-700' : 'text-slate-600' }}">
                        {{ $summary['desktop_shortcut'] ? '✓ Creado correctamente (Fynanzia)' : 'No solicitado' }}
                    </span>
                </div>
            </div>

            <div class="mt-7 flex flex-col gap-2.5 sm:flex-row sm:justify-center">
                <a
                    href="{{ route('dashboard') }}"
                    onclick="try { window.resizeTo(1280, 820); } catch (e) {}"
                    class="inline-flex items-center justify-center rounded-xl bg-[#0a2a66] px-6 py-3 text-sm font-bold text-white shadow-xs transition hover:bg-[#071e4a]"
                >
                    Abrir Fynanzia &rarr;
                </a>
            </div>
        </div>
    </div>
    <script>
        window.addEventListener('DOMContentLoaded', () => {
            setTimeout(() => {
                if (window.FynanziaSound) window.FynanziaSound.installSuccess();
            }, 180);
        });
    </script>
</body>
</html>
