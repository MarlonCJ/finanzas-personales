@extends('layouts.app')

@section('title', 'Compromisos y Recordatorios de Pago — Fynanzia')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Recordatorios y Compromisos de Pago</h1>
            <p class="mt-1 text-sm text-slate-500">Programa fechas personalizadas, activa pagos automáticos desde la cuenta que elijas y consulta la trazabilidad de cada descuento.</p>
        </div>
        <form method="POST" action="{{ route('commitments.process-due') }}">
            @csrf
            <button
                type="submit"
                class="inline-flex items-center gap-2 rounded-xl bg-[#0a2a66] px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-[#071e4a]"
            >
                <svg class="h-4 w-4 text-[#00c48c]" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75Z" />
                </svg>
                <span>Ejecutar pagos automáticos de hoy</span>
            </button>
        </form>
    </div>

    @if ($autoExecutedNow > 0)
        <div class="mb-6 flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white font-bold">✓</span>
            <span>Fynanzia ejecutó automáticamente <strong>{{ $autoExecutedNow }}</strong> pago(s) programado(s) para hoy y descontó el monto de sus cuentas configuradas. Revisa la trazabilidad abajo.</span>
        </div>
    @endif

    {{-- Indicadores KPI --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Compromisos activos</p>
            <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ $stats['active_count'] }}</p>
            <p class="mt-1 text-xs text-slate-500">Total comprometido: <strong class="text-slate-800">{{ \App\Support\Money::format($stats['total_committed'], $defaultCurrency) }}</strong></p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pagos automáticos activos</p>
            <p class="mt-2 text-2xl font-extrabold text-[#00a876]">{{ $stats['auto_pay_count'] }}</p>
            <p class="mt-1 text-xs text-slate-500">Se descuentan solos en la fecha indicada</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Próximos / vencidos</p>
            <p class="mt-2 text-2xl font-extrabold {{ $stats['due_alerts_count'] > 0 ? 'text-amber-600' : 'text-slate-900' }}">{{ $stats['due_alerts_count'] }}</p>
            <p class="mt-1 text-xs text-slate-500">Con alerta activa en la campana</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pagado este mes</p>
            <p class="mt-2 text-2xl font-extrabold text-[#0a2a66]">{{ \App\Support\Money::format($stats['paid_this_month'], $defaultCurrency) }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $stats['paid_count_this_month'] }} pago(s) · {{ $stats['auto_paid_count_this_month'] }} automático(s)</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-12">
        {{-- Formulario de nuevo compromiso --}}
        <section class="lg:col-span-5">
            <form
                method="POST"
                action="{{ route('commitments.store') }}"
                x-data="{ scheduleType: '{{ old('schedule_type', 'monthly') }}', autoPay: {{ old('auto_pay') ? 'true' : 'false' }} }"
                class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs space-y-4"
            >
                @csrf
                <div class="flex items-center gap-3 border-b border-slate-100 pb-4">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#e6fbf4] text-[#0a2a66]">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Nuevo compromiso o recordatorio</h2>
                        <p class="text-xs text-slate-500">Define fecha, cuenta de débito y si se paga automáticamente.</p>
                    </div>
                </div>

                @if ($accounts->isEmpty())
                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
                        Primero debes <a href="{{ route('accounts.create') }}" class="font-bold underline">crear una cuenta</a> para poder programar pagos y descuentos automáticos.
                    </div>
                @endif

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="title" class="block text-xs font-semibold text-slate-700">Nombre del pago o compromiso *</label>
                        <input
                            id="title"
                            name="title"
                            type="text"
                            required
                            value="{{ old('title') }}"
                            placeholder="Ej. Arriendo apartamento, Internet, Cuota crédito"
                            class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-[#0a2a66] focus:outline-none"
                        >
                        @error('title') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="creditor" class="block text-xs font-semibold text-slate-700">Proveedor / Acreedor</label>
                        <input
                            id="creditor"
                            name="creditor"
                            type="text"
                            value="{{ old('creditor') }}"
                            placeholder="Ej. EPM, Bancolombia, Claro"
                            class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-[#0a2a66] focus:outline-none"
                        >
                    </div>

                    <div>
                        <label for="amount" class="block text-xs font-semibold text-slate-700">Monto a pagar *</label>
                        <input
                            id="amount"
                            name="amount"
                            type="number"
                            step="0.01"
                            min="0.01"
                            required
                            value="{{ old('amount') }}"
                            placeholder="0.00"
                            class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-semibold focus:border-[#0a2a66] focus:outline-none"
                        >
                        @error('amount') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="account_id" class="block text-xs font-semibold text-slate-700">Cuenta desde donde se descontará *</label>
                        <select
                            id="account_id"
                            name="account_id"
                            required
                            class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-[#0a2a66] focus:outline-none"
                        >
                            <option value="">Selecciona una cuenta...</option>
                            @foreach ($accounts as $acc)
                                <option value="{{ $acc->id }}" @selected((string) old('account_id') === (string) $acc->id)>
                                    {{ $acc->name }} — Saldo: {{ \App\Support\Money::format((string) $acc->current_balance, $acc->currency) }}
                                </option>
                            @endforeach
                        </select>
                        @error('account_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="schedule_type" class="block text-xs font-semibold text-slate-700">Frecuencia *</label>
                        <select
                            id="schedule_type"
                            name="schedule_type"
                            x-model="scheduleType"
                            class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-[#0a2a66] focus:outline-none"
                        >
                            @foreach ($scheduleTypes as $stype)
                                <option value="{{ $stype->value }}">{{ $stype->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="next_due_date" class="block text-xs font-semibold text-slate-700">Fecha de pago *</label>
                        <input
                            id="next_due_date"
                            name="next_due_date"
                            type="date"
                            required
                            value="{{ old('next_due_date', now()->toDateString()) }}"
                            class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-[#0a2a66] focus:outline-none"
                        >
                        @error('next_due_date') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div x-show="scheduleType === 'custom_days'" x-cloak>
                        <label for="custom_interval_days" class="block text-xs font-semibold text-slate-700">Repetir cada (días) *</label>
                        <input
                            id="custom_interval_days"
                            name="custom_interval_days"
                            type="number"
                            min="1"
                            max="365"
                            value="{{ old('custom_interval_days', 30) }}"
                            class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-[#0a2a66] focus:outline-none"
                        >
                        @error('custom_interval_days') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="remind_days_before" class="block text-xs font-semibold text-slate-700">Avisar con anticipación (días)</label>
                        <input
                            id="remind_days_before"
                            name="remind_days_before"
                            type="number"
                            min="0"
                            max="60"
                            value="{{ old('remind_days_before', 3) }}"
                            class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-[#0a2a66] focus:outline-none"
                        >
                    </div>

                    <div>
                        <label for="category_id" class="block text-xs font-semibold text-slate-700">Categoría de gasto</label>
                        <select
                            id="category_id"
                            name="category_id"
                            class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-[#0a2a66] focus:outline-none"
                        >
                            <option value="">Sin categoría</option>
                            @foreach ($expenseCategories as $cat)
                                <option value="{{ $cat->id }}" @selected((string) old('category_id') === (string) $cat->id)>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="end_date" class="block text-xs font-semibold text-slate-700">Fecha fin (opcional)</label>
                        <input
                            id="end_date"
                            name="end_date"
                            type="date"
                            value="{{ old('end_date') }}"
                            class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-[#0a2a66] focus:outline-none"
                        >
                    </div>
                </div>

                {{-- Toggle Pago Automático --}}
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border-2 p-3.5 transition" :class="autoPay ? 'border-[#00c48c] bg-[#e6fbf4]/60' : 'border-slate-200 bg-slate-50'">
                    <input type="hidden" name="auto_pay" value="0">
                    <input
                        type="checkbox"
                        name="auto_pay"
                        value="1"
                        x-model="autoPay"
                        class="mt-0.5 h-4 w-4 rounded border-slate-300 text-[#00c48c] focus:ring-[#00c48c]"
                    >
                    <span>
                        <span class="block text-sm font-bold text-slate-900">Activar pago automático desde la cuenta</span>
                        <span class="block text-xs text-slate-600">Al llegar la fecha programada, Fynanzia descontará automáticamente el monto de la cuenta seleccionada, registrará el gasto y emitirá una notificación.</span>
                    </span>
                </label>

                <div>
                    <label for="notes" class="block text-xs font-semibold text-slate-700">Notas / referencia</label>
                    <textarea
                        id="notes"
                        name="notes"
                        rows="2"
                        placeholder="Ej. Número de contrato o referencia de pago"
                        class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-[#0a2a66] focus:outline-none"
                    >{{ old('notes') }}</textarea>
                </div>

                <button
                    type="submit"
                    @disabled($accounts->isEmpty())
                    class="w-full rounded-xl bg-[#00c48c] px-5 py-3 text-sm font-bold text-[#071a3f] shadow-xs transition hover:bg-[#00b07d] disabled:opacity-50"
                >
                    + Guardar compromiso de pago
                </button>
            </form>
        </section>

        {{-- Listado de compromisos configurados --}}
        <section class="lg:col-span-7 space-y-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
                <div class="mb-4 flex items-center justify-between gap-2">
                    <h2 class="text-base font-bold text-slate-900">Compromisos programados</h2>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">{{ $commitments->count() }} registrado(s)</span>
                </div>

                @if ($commitments->isEmpty())
                    <div class="rounded-xl border border-dashed border-slate-200 p-8 text-center">
                        <p class="text-sm font-semibold text-slate-700">Aún no tienes compromisos o recordatorios configurados</p>
                        <p class="mt-1 text-xs text-slate-500">Crea tu primer compromiso en el formulario de la izquierda para recibir recordatorios y habilitar pagos automáticos.</p>
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach ($commitments as $item)
                            @php
                                $daysLeft = $item->daysUntilDue();
                                $isCompleted = $item->status === \App\Enums\CommitmentStatus::Completed;
                                $isPaused = $item->status === \App\Enums\CommitmentStatus::Paused;
                            @endphp
                            <div class="rounded-xl border p-4 transition {{ $item->isOverdue() ? 'border-rose-200 bg-rose-50/40' : ($item->isDueSoon() ? 'border-amber-200 bg-amber-50/40' : 'border-slate-200 bg-white') }}">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h3 class="text-sm font-bold text-slate-900">{{ $item->title }}</h3>
                                            @if ($item->creditor)
                                                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">{{ $item->creditor }}</span>
                                            @endif
                                            @if ($item->auto_pay && ! $isCompleted)
                                                <span class="inline-flex items-center gap-1 rounded-full bg-[#e6fbf4] px-2.5 py-0.5 text-[11px] font-bold text-[#0a2a66]">
                                                    ⚡ Pago automático
                                                </span>
                                            @endif
                                            @if ($isCompleted)
                                                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800">Completado</span>
                                            @elseif ($isPaused)
                                                <span class="rounded-full bg-slate-200 px-2.5 py-0.5 text-[11px] font-bold text-slate-700">Pausado</span>
                                            @elseif ($item->isOverdue())
                                                <span class="rounded-full bg-rose-100 px-2.5 py-0.5 text-[11px] font-bold text-rose-700">Vencido hace {{ abs($daysLeft) }} día(s)</span>
                                            @elseif ($daysLeft === 0)
                                                <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">Vence hoy</span>
                                            @elseif ($item->isDueSoon())
                                                <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">En {{ $daysLeft }} día(s)</span>
                                            @else
                                                <span class="rounded-full bg-sky-50 px-2.5 py-0.5 text-[11px] font-semibold text-sky-700">Al día</span>
                                            @endif
                                        </div>

                                        <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-600">
                                            <span>Cuenta: <strong class="text-slate-900">{{ $item->account?->name ?? 'Sin cuenta' }}</strong></span>
                                            <span>Próximo pago: <strong class="text-slate-900">{{ $item->next_due_date->format('d/m/Y') }}</strong></span>
                                            <span>Frecuencia: <strong>{{ $item->schedule_type->shortLabel($item->custom_interval_days) }}</strong></span>
                                            <span>Aviso: {{ $item->remind_days_before }}d antes</span>
                                            <span>Pagos realizados: <strong>{{ $item->logs_count }}</strong></span>
                                        </div>
                                        @if ($item->notes)
                                            <p class="mt-1.5 text-xs text-slate-500">{{ $item->notes }}</p>
                                        @endif
                                    </div>

                                    <div class="text-right">
                                        <p class="text-lg font-extrabold text-[#0a2a66]">{{ \App\Support\Money::format((string) $item->amount, $item->currency) }}</p>
                                        @if ($item->category)
                                            <p class="text-[11px] text-slate-500">{{ $item->category->name }}</p>
                                        @endif
                                    </div>
                                </div>

                                <div class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3">
                                    @if (! $isCompleted)
                                        <form method="POST" action="{{ route('commitments.pay', $item) }}" data-confirm="¿Deseas ejecutar el pago de «{{ $item->title }}» ahora y descontar {{ \App\Support\Money::format((string) $item->amount, $item->currency) }} de «{{ $item->account?->name }}»?">
                                            @csrf
                                            <button type="submit" class="rounded-lg bg-[#0a2a66] px-3 py-1.5 text-xs font-bold text-white transition hover:bg-[#071e4a]">
                                                Pagar ahora
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ route('commitments.toggle-autopay', $item) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                                {{ $item->auto_pay ? 'Desactivar automático' : 'Activar automático' }}
                                            </button>
                                        </form>

                                        <form method="POST" action="{{ route('commitments.toggle-status', $item) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                                {{ $isPaused ? 'Reanudar' : 'Pausar' }}
                                            </button>
                                        </form>
                                    @endif

                                    <a href="{{ route('commitments.edit', $item) }}" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                                        Editar
                                    </a>

                                    <form method="POST" action="{{ route('commitments.destroy', $item) }}" data-confirm="¿Seguro que deseas eliminar el compromiso «{{ $item->title }}»? Los movimientos ya descontados en tu historial no se borrarán.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-rose-200 bg-white px-3 py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-50">
                                            Eliminar
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>
    </div>

    {{-- Trazabilidad completa de pagos realizados --}}
    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-900">Trazabilidad de pagos realizados</h2>
                <p class="text-xs text-slate-500">Historial auditado de cada pago automático o manual, cuenta descontada y variación exacta de saldo.</p>
            </div>
            <span class="rounded-full bg-[#e6fbf4] px-3 py-1 text-xs font-bold text-[#0a2a66]">{{ $logs->count() }} registro(s)</span>
        </div>

        @if ($logs->isEmpty())
            <div class="rounded-xl border border-dashed border-slate-200 p-6 text-center text-xs text-slate-500">
                Todavía no se han ejecutado pagos de compromisos. Cuando se realice un pago automático o manual, aparecerá aquí con su saldo antes y después.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Fecha y hora</th>
                            <th class="px-4 py-3">Compromiso</th>
                            <th class="px-4 py-3">Cuenta descontada</th>
                            <th class="px-4 py-3">Modo</th>
                            <th class="px-4 py-3 text-right">Monto</th>
                            <th class="px-4 py-3 text-right">Saldo antes → después</th>
                            <th class="px-4 py-3">Detalle</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($logs as $log)
                            <tr class="hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-700">
                                    {{ $log->paid_at->format('d/m/Y H:i') }}
                                    <span class="block text-[10px] text-slate-400">Prog: {{ $log->scheduled_for->format('d/m/Y') }}</span>
                                </td>
                                <td class="px-4 py-3 font-bold text-slate-900">
                                    {{ $log->commitment?->title ?? 'Compromiso eliminado' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">
                                    {{ $log->account?->name ?? 'Cuenta eliminada' }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    @if ($log->execution_mode === 'automatic')
                                        <span class="inline-flex items-center rounded-full bg-[#e6fbf4] px-2.5 py-0.5 text-[11px] font-bold text-[#0a2a66]">⚡ Automático</span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700">Manual</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-extrabold text-rose-600">
                                    -{{ \App\Support\Money::format((string) $log->amount, $log->currency) }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right text-slate-600">
                                    @if ($log->account_balance_before !== null && $log->account_balance_after !== null)
                                        <span>{{ \App\Support\Money::format((string) $log->account_balance_before, $log->currency) }}</span>
                                        <span class="mx-1 text-slate-400">→</span>
                                        <strong class="text-slate-900">{{ \App\Support\Money::format((string) $log->account_balance_after, $log->currency) }}</strong>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-500">
                                    {{ $log->notes }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
