@php
    $isEdit = isset($budget);
    $currentYear = (int) old('year', $isEdit ? $budget->year : ($selectedYear ?? now()->year));
    $currentMonth = (int) old('month', $isEdit ? $budget->month : ($selectedMonth ?? now()->month));
    $currentCategoryId = (string) old('category_id', $isEdit ? $budget->category_id : '');
@endphp

<div class="space-y-5">
    <div>
        <label for="category_id" class="block text-sm font-medium text-slate-700">Categoría de gasto</label>
        <select
            id="category_id"
            name="category_id"
            required
            class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 focus:outline-none"
        >
            <option value="">Selecciona una categoría</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected($currentCategoryId === (string) $category->id)>
                    {{ $category->full_name }}
                </option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-slate-500">Si eliges una categoría principal, el consumo incluirá automáticamente sus subcategorías.</p>
        @error('category_id')
            <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="month" class="block text-sm font-medium text-slate-700">Mes</label>
            <select
                id="month"
                name="month"
                required
                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 focus:outline-none"
            >
                @foreach ($months as $num => $label)
                    <option value="{{ $num }}" @selected($currentMonth === $num)>{{ $label }}</option>
                @endforeach
            </select>
            @error('month')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="year" class="block text-sm font-medium text-slate-700">Año</label>
            <input
                id="year"
                name="year"
                type="number"
                min="2020"
                max="2100"
                value="{{ $currentYear }}"
                required
                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 focus:outline-none"
            >
            @error('year')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="amount" class="block text-sm font-medium text-slate-700">Límite presupuestado</label>
            <input
                id="amount"
                name="amount"
                type="number"
                step="0.01"
                min="0.01"
                value="{{ old('amount', $isEdit ? $budget->amount : '') }}"
                required
                placeholder="500000.00"
                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-900 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 focus:outline-none"
            >
            @error('amount')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="alert_threshold" class="block text-sm font-medium text-slate-700">Umbral de alerta (%)</label>
            <input
                id="alert_threshold"
                name="alert_threshold"
                type="number"
                min="1"
                max="100"
                value="{{ old('alert_threshold', $isEdit ? $budget->alert_threshold : 80) }}"
                required
                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 focus:outline-none"
            >
            <p class="mt-1 text-xs text-slate-500">Se mostrará alerta preventiva al alcanzar este porcentaje.</p>
            @error('alert_threshold')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <label for="notes" class="block text-sm font-medium text-slate-700">Notas (opcional)</label>
        <textarea
            id="notes"
            name="notes"
            rows="2"
            class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 focus:outline-none"
        >{{ old('notes', $isEdit ? $budget->notes : '') }}</textarea>
        @error('notes')
            <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4">
        <a
            href="{{ route('budgets.index', ['year' => $currentYear, 'month' => $currentMonth]) }}"
            class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50"
        >
            Cancelar
        </a>
        <button
            type="submit"
            class="rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-teal-800"
        >
            {{ $isEdit ? 'Guardar cambios' : 'Crear presupuesto' }}
        </button>
    </div>
</div>
