@extends('layouts.app')

@section('title', 'Metas de ahorro — '.config('app.name'))
@section('header', 'Metas de ahorro')
@section('subheader', 'Define objetivos financieros, haz seguimiento al avance y registra aportes vinculados a tus cuentas.')

@section('actions')
    <a
        href="{{ route('goals.create') }}"
        class="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-teal-800"
    >
        <span>+ Nueva meta</span>
    </a>
@endsection

@section('content')
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total ahorrado en metas</p>
            <p class="mt-2 text-2xl font-bold text-teal-700">
                {{ \App\Support\Money::format($totalSaved, $defaultCurrency) }}
            </p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Objetivo combinado</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">
                {{ \App\Support\Money::format($totalTarget, $defaultCurrency) }}
            </p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Metas completadas</p>
            <p class="mt-2 text-2xl font-bold text-emerald-700">{{ $completedCount }}</p>
        </div>
    </div>

    @if ($goals->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
            <h2 class="text-base font-semibold text-slate-900">Aún no has creado metas de ahorro</h2>
            <p class="mt-1 text-sm text-slate-500">Crea tu fondo de emergencia, un viaje o la cuota inicial de un proyecto.</p>
            <a
                href="{{ route('goals.create') }}"
                class="mt-4 inline-flex items-center rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800"
            >
                + Crear primera meta
            </a>
        </div>
    @else
        <div class="grid gap-5 md:grid-cols-2">
            @foreach ($goals as $goal)
                @php
                    $percentage = $goal->progressPercentage();
                    $barWidth = min(100.0, $percentage);
                    $suggestedMonthly = $goal->suggestedMonthlyContribution();
                @endphp
                <article
                    x-data="{ action: null }"
                    class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs {{ $goal->status === \App\Enums\SavingsGoalStatus::Cancelled ? 'opacity-65' : '' }}"
                >
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="h-3.5 w-3.5 shrink-0 rounded-full" style="background-color: {{ $goal->color }}"></span>
                                <div class="min-w-0">
                                    <h2 class="truncate text-base font-semibold text-slate-900">{{ $goal->name }}</h2>
                                    <p class="text-xs text-slate-500">
                                        @if ($goal->account)
                                            Cuenta destino: {{ $goal->account->name }}
                                        @else
                                            Sin cuenta vinculada
                                        @endif
                                        @if ($goal->target_date)
                                            · Fecha meta: {{ $goal->target_date->format('d/m/Y') }}
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <span class="shrink-0 inline-flex items-center rounded-md px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $goal->status->badgeClasses() }}">
                                {{ $goal->status->label() }}
                            </span>
                        </div>

                        <div class="mt-4">
                            <div class="flex items-baseline justify-between text-sm">
                                <span class="font-bold text-slate-900">
                                    {{ \App\Support\Money::format((string) $goal->current_amount, $goal->currency) }}
                                </span>
                                <span class="text-xs font-semibold text-slate-600">{{ $percentage }}%</span>
                            </div>

                            <div class="mt-1.5 h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                                <div
                                    class="h-full rounded-full transition-all"
                                    style="width: {{ $barWidth }}%; background-color: {{ $goal->color }}"
                                ></div>
                            </div>

                            <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500">
                                <span>Objetivo: {{ \App\Support\Money::format((string) $goal->target_amount, $goal->currency) }}</span>
                                <span>Faltan: {{ \App\Support\Money::format($goal->remainingAmount(), $goal->currency) }}</span>
                            </div>

                            @if ($suggestedMonthly !== null && \App\Support\Money::toCents($suggestedMonthly) > 0)
                                <p class="mt-2 rounded-lg bg-slate-50 px-3 py-1.5 text-xs text-slate-600">
                                    Aporte sugerido: <strong class="text-slate-900">{{ \App\Support\Money::format($suggestedMonthly, $goal->currency) }} / mes</strong>
                                </p>
                            @endif
                        </div>

                        {{-- Panel rápido de aporte --}}
                        <form
                            x-show="action === 'contribute'"
                            x-cloak
                            method="POST"
                            action="{{ route('goals.contribute', $goal) }}"
                            class="mt-4 space-y-3 rounded-xl border border-teal-200 bg-teal-50/50 p-3.5"
                        >
                            @csrf
                            <p class="text-xs font-semibold text-teal-900">Registrar aporte</p>
                            <div class="grid gap-2 sm:grid-cols-2">
                                <input
                                    name="amount"
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    required
                                    placeholder="Monto del aporte"
                                    class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                                >
                                @if ($goal->account_id !== null)
                                    <select
                                        name="from_account_id"
                                        class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                                    >
                                        <option value="">Solo sumar a la meta</option>
                                        @foreach ($accounts as $acc)
                                            @if ($acc->id !== $goal->account_id)
                                                <option value="{{ $acc->id }}">Transferir desde {{ $acc->name }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                @endif
                            </div>
                            <div class="flex justify-end gap-2">
                                <button type="button" @click="action = null" class="rounded-lg px-3 py-1.5 text-xs font-medium text-slate-600 hover:bg-white">Cancelar</button>
                                <button type="submit" class="rounded-lg bg-teal-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-teal-800">Confirmar aporte</button>
                            </div>
                        </form>

                        {{-- Panel rápido de retiro --}}
                        <form
                            x-show="action === 'withdraw'"
                            x-cloak
                            method="POST"
                            action="{{ route('goals.withdraw', $goal) }}"
                            class="mt-4 space-y-3 rounded-xl border border-amber-200 bg-amber-50/50 p-3.5"
                        >
                            @csrf
                            <p class="text-xs font-semibold text-amber-900">Retirar de la meta</p>
                            <input
                                name="amount"
                                type="number"
                                step="0.01"
                                min="0.01"
                                max="{{ $goal->current_amount }}"
                                required
                                placeholder="Monto a retirar"
                                class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                            >
                            <div class="flex justify-end gap-2">
                                <button type="button" @click="action = null" class="rounded-lg px-3 py-1.5 text-xs font-medium text-slate-600 hover:bg-white">Cancelar</button>
                                <button type="submit" class="rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-700">Confirmar retiro</button>
                            </div>
                        </form>
                    </div>

                    <div class="mt-5 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3">
                        <div class="flex items-center gap-2">
                            @if ($goal->status !== \App\Enums\SavingsGoalStatus::Cancelled)
                                <button
                                    type="button"
                                    @click="action = action === 'contribute' ? null : 'contribute'"
                                    class="rounded-lg bg-teal-50 px-3 py-1.5 text-xs font-semibold text-teal-700 hover:bg-teal-100"
                                >
                                    + Aportar
                                </button>
                            @endif
                            @if (\App\Support\Money::toCents((string) $goal->current_amount) > 0)
                                <button
                                    type="button"
                                    @click="action = action === 'withdraw' ? null : 'withdraw'"
                                    class="rounded-lg bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700 hover:bg-amber-100"
                                >
                                    Retirar
                                </button>
                            @endif
                        </div>

                        <div class="flex items-center gap-2">
                            <a href="{{ route('goals.edit', $goal) }}" class="text-xs font-semibold text-slate-600 hover:text-teal-700">Editar</a>
                            <form method="POST" action="{{ route('goals.destroy', $goal) }}" onsubmit="return confirm('¿Eliminar esta meta de ahorro?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-800">Eliminar</button>
                            </form>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection
