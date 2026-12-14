@php
    $isEdit = isset($goal);
@endphp

<div class="space-y-5">
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="name" class="block text-sm font-medium text-slate-700">Nombre de la meta</label>
            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name', $isEdit ? $goal->name : '') }}"
                required
                placeholder="Ej. Fondo de emergencia, Viaje, Computador"
                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
            >
            @error('name') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="account_id" class="block text-sm font-medium text-slate-700">Cuenta destino del ahorro (opcional)</label>
            <select
                id="account_id"
                name="account_id"
                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
            >
                <option value="">Sin cuenta vinculada</option>
                @foreach ($accounts as $account)
                    <option value="{{ $account->id }}" @selected((string) old('account_id', $isEdit ? ($goal->account_id ?? '') : '') === (string) $account->id)>
                        {{ $account->name }} ({{ $account->currency }})
                    </option>
                @endforeach
            </select>
            @error('account_id') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="target_amount" class="block text-sm font-medium text-slate-700">Monto objetivo</label>
            <input
                id="target_amount"
                name="target_amount"
                type="number"
                step="0.01"
                min="0.01"
                value="{{ old('target_amount', $isEdit ? $goal->target_amount : '') }}"
                required
                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-900 focus:border-teal-600 focus:outline-none"
            >
            @error('target_amount') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>

        @if (! $isEdit)
            <div>
                <label for="current_amount" class="block text-sm font-medium text-slate-700">Ahorro inicial (opcional)</label>
                <input
                    id="current_amount"
                    name="current_amount"
                    type="number"
                    step="0.01"
                    min="0"
                    value="{{ old('current_amount', '0.00') }}"
                    class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                >
                @error('current_amount') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
        @else
            <div>
                <label for="status" class="block text-sm font-medium text-slate-700">Estado</label>
                <select
                    id="status"
                    name="status"
                    class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                >
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(old('status', $goal->status->value) === $status->value)>
                            {{ $status->label() }}
                        </option>
                    @endforeach
                </select>
                @error('status') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
        @endif
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="target_date" class="block text-sm font-medium text-slate-700">Fecha objetivo (opcional)</label>
            <input
                id="target_date"
                name="target_date"
                type="date"
                value="{{ old('target_date', $isEdit ? $goal->target_date?->toDateString() : '') }}"
                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
            >
            @error('target_date') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="color" class="block text-sm font-medium text-slate-700">Color</label>
            <input
                id="color"
                name="color"
                type="color"
                value="{{ old('color', $isEdit ? $goal->color : '#0d9488') }}"
                class="mt-1.5 block h-10 w-full cursor-pointer rounded-xl border border-slate-300 bg-white p-1"
            >
            @error('color') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>
    </div>

    <div>
        <label for="notes" class="block text-sm font-medium text-slate-700">Notas (opcional)</label>
        <textarea
            id="notes"
            name="notes"
            rows="2"
            class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
        >{{ old('notes', $isEdit ? $goal->notes : '') }}</textarea>
        @error('notes') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
    </div>

    <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4">
        <a href="{{ route('goals.index') }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancelar</a>
        <button type="submit" class="rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-teal-800">
            {{ $isEdit ? 'Guardar cambios' : 'Crear meta' }}
        </button>
    </div>
</div>
