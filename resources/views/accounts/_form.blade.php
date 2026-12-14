@php
    $isEdit = isset($account);
    $selectedType = old('type', $isEdit ? $account->type->value : \App\Enums\AccountType::Bank->value);
@endphp

<div
    x-data="{ type: '{{ $selectedType }}' }"
    class="space-y-5"
>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="name" class="block text-sm font-medium text-slate-700">Nombre de la cuenta</label>
            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name', $isEdit ? $account->name : '') }}"
                required
                placeholder="Ej. Bancolombia Ahorros, Nequi, Efectivo"
                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 focus:outline-none"
            >
            @error('name')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="type" class="block text-sm font-medium text-slate-700">Tipo de cuenta</label>
            <select
                id="type"
                name="type"
                x-model="type"
                required
                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 focus:outline-none"
            >
                @foreach ($accountTypes as $accountType)
                    <option value="{{ $accountType->value }}" @selected($selectedType === $accountType->value)>
                        {{ $accountType->label() }}
                    </option>
                @endforeach
            </select>
            @error('type')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div>
            <label for="initial_balance" class="block text-sm font-medium text-slate-700">Saldo inicial</label>
            <input
                id="initial_balance"
                name="initial_balance"
                type="number"
                step="0.01"
                value="{{ old('initial_balance', $isEdit ? $account->initial_balance : '0.00') }}"
                required
                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 focus:outline-none"
            >
            @if ($isEdit)
                <p class="mt-1 text-xs text-slate-500">Si modificas el saldo inicial, el saldo actual se ajustará por la diferencia.</p>
            @endif
            @error('initial_balance')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="currency" class="block text-sm font-medium text-slate-700">Moneda</label>
            <select
                id="currency"
                name="currency"
                required
                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 focus:outline-none"
            >
                @php $selectedCurrency = old('currency', $isEdit ? $account->currency : ($defaultCurrency ?? 'COP')); @endphp
                <option value="COP" @selected($selectedCurrency === 'COP')>COP — Peso colombiano</option>
                <option value="USD" @selected($selectedCurrency === 'USD')>USD — Dólar</option>
                <option value="EUR" @selected($selectedCurrency === 'EUR')>EUR — Euro</option>
            </select>
            @error('currency')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="color" class="block text-sm font-medium text-slate-700">Color identificativo</label>
            <input
                id="color"
                name="color"
                type="color"
                value="{{ old('color', $isEdit ? $account->color : '#0f766e') }}"
                class="mt-1.5 block h-10 w-full cursor-pointer rounded-xl border border-slate-300 bg-white p-1"
            >
            @error('color')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- Campos opcionales para tarjeta de crédito --}}
    <div
        x-show="type === 'credit_card'"
        x-cloak
        class="grid gap-4 rounded-xl border border-amber-200 bg-amber-50/50 p-4 sm:grid-cols-3"
    >
        <div>
            <label for="credit_limit" class="block text-sm font-medium text-slate-700">Cupo total (opcional)</label>
            <input
                id="credit_limit"
                name="credit_limit"
                type="number"
                step="0.01"
                min="0"
                value="{{ old('credit_limit', $isEdit ? $account->credit_limit : '') }}"
                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
            >
            @error('credit_limit')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="billing_day" class="block text-sm font-medium text-slate-700">Día de corte (1-31)</label>
            <input
                id="billing_day"
                name="billing_day"
                type="number"
                min="1"
                max="31"
                value="{{ old('billing_day', $isEdit ? $account->billing_day : '') }}"
                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
            >
            @error('billing_day')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="payment_due_day" class="block text-sm font-medium text-slate-700">Día límite pago (1-31)</label>
            <input
                id="payment_due_day"
                name="payment_due_day"
                type="number"
                min="1"
                max="31"
                value="{{ old('payment_due_day', $isEdit ? $account->payment_due_day : '') }}"
                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
            >
            @error('payment_due_day')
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
        >{{ old('notes', $isEdit ? $account->notes : '') }}</textarea>
        @error('notes')
            <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex items-center gap-2">
        <input type="hidden" name="is_active" value="0">
        <input
            id="is_active"
            name="is_active"
            type="checkbox"
            value="1"
            @checked((bool) old('is_active', $isEdit ? $account->is_active : true))
            class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-600"
        >
        <label for="is_active" class="text-sm text-slate-700">Cuenta activa (incluir en saldo consolidado)</label>
    </div>

    <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4">
        <a
            href="{{ route('accounts.index') }}"
            class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50"
        >
            Cancelar
        </a>
        <button
            type="submit"
            class="rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-teal-800"
        >
            {{ $isEdit ? 'Guardar cambios' : 'Crear cuenta' }}
        </button>
    </div>
</div>
