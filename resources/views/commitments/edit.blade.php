@extends('layouts.app')

@section('title', 'Editar Compromiso — Fynanzia')

@section('content')
    <div class="mx-auto max-w-2xl">
        <div class="mb-6 flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Editar compromiso</h1>
                <p class="mt-1 text-sm text-slate-500">Actualiza la fecha, monto, cuenta de débito o el modo de pago automático.</p>
            </div>
            <a href="{{ route('commitments.index') }}" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                ← Volver a compromisos
            </a>
        </div>

        <form
            method="POST"
            action="{{ route('commitments.update', $commitment) }}"
            x-data="{ scheduleType: '{{ old('schedule_type', $commitment->schedule_type->value) }}', autoPay: {{ old('auto_pay', $commitment->auto_pay) ? 'true' : 'false' }} }"
            class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs space-y-4"
        >
            @csrf
            @method('PUT')

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="title" class="block text-xs font-semibold text-slate-700">Nombre del pago o compromiso *</label>
                    <input id="title" name="title" type="text" required value="{{ old('title', $commitment->title) }}" class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-[#0a2a66] focus:outline-none">
                    @error('title') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="creditor" class="block text-xs font-semibold text-slate-700">Proveedor / Acreedor</label>
                    <input id="creditor" name="creditor" type="text" value="{{ old('creditor', $commitment->creditor) }}" class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-[#0a2a66] focus:outline-none">
                </div>

                <div>
                    <label for="amount" class="block text-xs font-semibold text-slate-700">Monto *</label>
                    <input id="amount" name="amount" type="number" step="0.01" min="0.01" required value="{{ old('amount', (string) $commitment->amount) }}" class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-semibold focus:border-[#0a2a66] focus:outline-none">
                    @error('amount') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="account_id" class="block text-xs font-semibold text-slate-700">Cuenta de débito *</label>
                    <select id="account_id" name="account_id" required class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-[#0a2a66] focus:outline-none">
                        @foreach ($accounts as $acc)
                            <option value="{{ $acc->id }}" @selected((string) old('account_id', $commitment->account_id) === (string) $acc->id)>
                                {{ $acc->name }} — Saldo: {{ \App\Support\Money::format((string) $acc->current_balance, $acc->currency) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="schedule_type" class="block text-xs font-semibold text-slate-700">Frecuencia *</label>
                    <select id="schedule_type" name="schedule_type" x-model="scheduleType" class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-[#0a2a66] focus:outline-none">
                        @foreach ($scheduleTypes as $stype)
                            <option value="{{ $stype->value }}">{{ $stype->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="next_due_date" class="block text-xs font-semibold text-slate-700">Próxima fecha de pago *</label>
                    <input id="next_due_date" name="next_due_date" type="date" required value="{{ old('next_due_date', $commitment->next_due_date->toDateString()) }}" class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-[#0a2a66] focus:outline-none">
                </div>

                <div x-show="scheduleType === 'custom_days'" x-cloak>
                    <label for="custom_interval_days" class="block text-xs font-semibold text-slate-700">Repetir cada (días) *</label>
                    <input id="custom_interval_days" name="custom_interval_days" type="number" min="1" max="365" value="{{ old('custom_interval_days', $commitment->custom_interval_days ?? 30) }}" class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-[#0a2a66] focus:outline-none">
                </div>

                <div>
                    <label for="remind_days_before" class="block text-xs font-semibold text-slate-700">Avisar con anticipación (días)</label>
                    <input id="remind_days_before" name="remind_days_before" type="number" min="0" max="60" value="{{ old('remind_days_before', $commitment->remind_days_before) }}" class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-[#0a2a66] focus:outline-none">
                </div>

                <div>
                    <label for="category_id" class="block text-xs font-semibold text-slate-700">Categoría de gasto</label>
                    <select id="category_id" name="category_id" class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-[#0a2a66] focus:outline-none">
                        <option value="">Sin categoría</option>
                        @foreach ($expenseCategories as $cat)
                            <option value="{{ $cat->id }}" @selected((string) old('category_id', $commitment->category_id) === (string) $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="end_date" class="block text-xs font-semibold text-slate-700">Fecha fin (opcional)</label>
                    <input id="end_date" name="end_date" type="date" value="{{ old('end_date', $commitment->end_date?->toDateString()) }}" class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-[#0a2a66] focus:outline-none">
                </div>
            </div>

            <label class="flex cursor-pointer items-start gap-3 rounded-xl border-2 p-3.5 transition" :class="autoPay ? 'border-[#00c48c] bg-[#e6fbf4]/60' : 'border-slate-200 bg-slate-50'">
                <input type="hidden" name="auto_pay" value="0">
                <input type="checkbox" name="auto_pay" value="1" x-model="autoPay" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-[#00c48c] focus:ring-[#00c48c]">
                <span>
                    <span class="block text-sm font-bold text-slate-900">Pago automático activo</span>
                    <span class="block text-xs text-slate-600">Descuenta el monto automáticamente en la fecha configurada y notifica la novedad.</span>
                </span>
            </label>

            <div>
                <label for="notes" class="block text-xs font-semibold text-slate-700">Notas</label>
                <textarea id="notes" name="notes" rows="2" class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-[#0a2a66] focus:outline-none">{{ old('notes', $commitment->notes) }}</textarea>
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4">
                <a href="{{ route('commitments.index') }}" class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Cancelar</a>
                <button type="submit" class="rounded-xl bg-[#0a2a66] px-6 py-2.5 text-xs font-bold text-white shadow-xs hover:bg-[#071e4a]">
                    Guardar cambios
                </button>
            </div>
        </form>
    </div>
@endsection
