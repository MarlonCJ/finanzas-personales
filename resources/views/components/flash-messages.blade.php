@if (session('status'))
    <div
        x-data="{ show: true }"
        x-init="if (window.FynanziaSound) window.FynanziaSound.success()"
        x-show="show"
        class="mb-4 flex items-start justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
        role="status"
    >
        <span><strong class="font-bold">Fynanzia:</strong> {{ session('status') }}</span>
        <button type="button" @click="show = false" class="text-emerald-600 hover:text-emerald-900" aria-label="Cerrar">
            &times;
        </button>
    </div>
@endif

@if (session('error'))
    <div
        x-data="{ show: true }"
        x-init="if (window.FynanziaSound) window.FynanziaSound.error()"
        x-show="show"
        class="mb-4 flex items-start justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800"
        role="alert"
    >
        <span><strong class="font-bold">Fynanzia:</strong> {{ session('error') }}</span>
        <button type="button" @click="show = false" class="text-rose-600 hover:text-rose-900" aria-label="Cerrar">
            &times;
        </button>
    </div>
@endif
