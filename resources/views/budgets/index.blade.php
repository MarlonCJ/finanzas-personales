@extends('layouts.app')

@section('title', 'Presupuestos — '.config('app.name'))
@section('header', 'Presupuestos')
@section('subheader', 'Control de límites mensuales por categoría — '.$monthLabel)

@section('actions')
    <form method="POST" action="{{ route('budgets.copy-previous') }}">
        @csrf
        <input type="hidden" name="year" value="{{ $year }}">
        <input type="hidden" name="month" value="{{ $month }}">
        <button
            type="submit"
            class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-2xs transition hover:bg-slate-50"
        >
            Copiar mes anterior
        </button>
    </form>

    <a
        href="{{ route('budgets.create', ['year' => $year, 'month' => $month]) }}"
        class="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-teal-800"
    >
        <span>+ Nuevo presupuesto</span>
    </a>
@endsection

@section('content')
    {{-- Selector de periodo --}}
    <form method="GET" action="{{ route('budgets.index') }}" class="mb-6 flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
        <div>
            <label for="month" class="block text-xs font-medium text-slate-600">Mes</label>
            <select
                id="month"
                name="month"
                class="mt-1 block rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
            >
                @foreach ($months as $num => $label)
                    <option value="{{ $num }}" @selected($month === $num)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="year" class="block text-xs font-medium text-slate-600">Año</label>
            <select
                id="year"
                name="year"
                class="mt-1 block rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
            >
                @foreach ($years as $y)
                    <option value="{{ $y }}" @selected($year === $y)>{{ $y }}</option>
                @endforeach
            </select>
        </div>

        <button
            type="submit"
            class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800"
        >
            Ver mes
        </button>
    </form>

    {{-- KPIs del mes --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total presupuestado</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">
                {{ \App\Support\Money::format($totalBudgeted, $defaultCurrency) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">{{ count($items) }} {{ count($items) === 1 ? 'categoría' : 'categorías' }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Consumido</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">
                {{ \App\Support\Money::format($totalSpent, $defaultCurrency) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">{{ $overallPercentage }}% del total presupuestado</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Disponible</p>
            @php $remCents = \App\Support\Money::toCents($totalRemaining); @endphp
            <p class="mt-2 text-2xl font-bold {{ $remCents < 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                {{ \App\Support\Money::format($totalRemaining, $defaultCurrency) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">{{ $remCents < 0 ? 'Sobregiro acumulado' : 'Margen disponible' }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Alertas activas</p>
            <div class="mt-2 flex items-center gap-2">
                <span class="rounded-lg bg-rose-50 px-2.5 py-1 text-sm font-bold text-rose-700">
                    {{ $exceededCount }} excedidos
                </span>
                <span class="rounded-lg bg-amber-50 px-2.5 py-1 text-sm font-bold text-amber-700">
                    {{ $warningCount }} en alerta
                </span>
            </div>
        </div>
    </div>

    {{-- Lista de presupuestos --}}
    @if (empty($items))
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
            <h2 class="text-base font-semibold text-slate-900">No tienes presupuestos para {{ $monthLabel }}</h2>
            <p class="mt-1 text-sm text-slate-500">
                Define límites mensuales por categoría de gasto o copia los del mes anterior para mantener tus gastos bajo control.
            </p>
            <div class="mt-4 flex flex-wrap justify-center gap-3">
                <a
                    href="{{ route('budgets.create', ['year' => $year, 'month' => $month]) }}"
                    class="inline-flex items-center rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800"
                >
                    + Crear primer presupuesto
                </a>
            </div>
        </div>
    @else
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($items as $item)
                @php
                    $budget = $item['budget'];
                    $status = $item['status'];
                    $remainingCents = \App\Support\Money::toCents($item['remaining']);
                @endphp
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span
                                class="h-3.5 w-3.5 shrink-0 rounded-full"
                                style="background-color: {{ $budget->category?->color ?? '#64748b' }}"
                            ></span>
                            <div class="min-w-0">
                                <h2 class="truncate text-base font-semibold text-slate-900">
                                    {{ $budget->category?->full_name }}
                                </h2>
                                <p class="text-xs text-slate-500">
                                    Alerta al {{ $budget->alert_threshold }}%
                                    @if ($budget->category?->parent_id === null && $budget->category->children->isNotEmpty())
                                        · Incluye subcategorías
                                    @endif
                                </p>
                            </div>
                        </div>

                        <span class="shrink-0 inline-flex items-center rounded-md px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $status->badgeClasses() }}">
                            {{ $status->label() }} ({{ $item['percentage'] }}%)
                        </span>
                    </div>

                    {{-- Barra de progreso --}}
                    <div class="mt-4">
                        <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                            <div
                                class="h-full rounded-full transition-all {{ $status->barClasses() }}"
                                style="width: {{ $item['barWidth'] }}%"
                            ></div>
                        </div>

                        <div class="mt-2.5 flex items-center justify-between text-sm">
                            <div>
                                <span class="font-semibold text-slate-900">
                                    {{ \App\Support\Money::format($item['spent'], $budget->currency) }}
                                </span>
                                <span class="text-slate-500">
                                    de {{ \App\Support\Money::format($item['limit'], $budget->currency) }}
                                </span>
                            </div>

                            <div class="text-xs font-semibold {{ $remainingCents < 0 ? 'text-rose-700' : 'text-emerald-700' }}">
                                @if ($remainingCents < 0)
                                    Excedido en {{ \App\Support\Money::format(\App\Support\Money::fromCents(abs($remainingCents)), $budget->currency) }}
                                @else
                                    Restan {{ \App\Support\Money::format($item['remaining'], $budget->currency) }}
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 flex items-center justify-end gap-2 border-t border-slate-100 pt-3">
                        <a
                            href="{{ route('budgets.edit', $budget) }}"
                            class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                        >
                            Editar
                        </a>
                        <form
                            method="POST"
                            action="{{ route('budgets.destroy', $budget) }}"
                            onsubmit="return confirm('¿Eliminar este presupuesto?');"
                        >
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50"
                            >
                                Eliminar
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
@endsection
