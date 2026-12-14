@extends('layouts.app')

@section('title', 'Dashboard — '.config('app.name'))
@section('header', 'Resumen financiero')
@section('subheader', 'Estado de tus finanzas para '.$monthLabel)

@section('actions')
    <a
        href="{{ route('transactions.create') }}"
        class="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-teal-800"
    >
        <span>+ Nuevo movimiento</span>
    </a>
@endsection

@section('content')
    {{-- KPIs del mes actual --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Saldo total consolidado</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-slate-900">
                {{ \App\Support\Money::format($totalBalance, $defaultCurrency) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">{{ $accounts->count() }} {{ $accounts->count() === 1 ? 'cuenta activa' : 'cuentas activas' }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Ingresos del mes</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-emerald-700">
                +{{ \App\Support\Money::format($monthlyIncome, $defaultCurrency) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">{{ $monthLabel }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Gastos del mes</p>
            <p class="mt-2 text-2xl font-bold tracking-tight text-rose-700">
                -{{ \App\Support\Money::format($monthlyExpense, $defaultCurrency) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">{{ $monthLabel }}</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Balance neto del mes</p>
            @php $netCents = \App\Support\Money::toCents($netBalance); @endphp
            <p class="mt-2 text-2xl font-bold tracking-tight {{ $netCents >= 0 ? 'text-teal-700' : 'text-rose-700' }}">
                {{ $netCents > 0 ? '+' : '' }}{{ \App\Support\Money::format($netBalance, $defaultCurrency) }}
            </p>
            <p class="mt-1 text-xs text-slate-500">Ingresos menos gastos (sin transferencias)</p>
        </div>
    </div>

    {{-- Resumen por cuenta --}}
    <section class="mt-6">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-base font-semibold text-slate-900">Resumen por cuenta</h2>
            <a href="{{ route('accounts.index') }}" class="text-xs font-semibold text-teal-700 hover:text-teal-800">Gestionar cuentas &rarr;</a>
        </div>

        @if ($accounts->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-6 text-center text-sm text-slate-600">
                No tienes cuentas activas aún.
                <a href="{{ route('accounts.create') }}" class="font-semibold text-teal-700 underline">Crea tu primera cuenta</a>.
            </div>
        @else
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($accounts as $account)
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
                        <div class="flex items-center gap-2.5">
                            <span class="h-3 w-3 shrink-0 rounded-full" style="background-color: {{ $account->color }}"></span>
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $account->name }}</p>
                        </div>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $account->type->label() }}</p>
                        <p class="mt-3 text-lg font-bold {{ \App\Support\Money::toCents((string) $account->current_balance) < 0 ? 'text-rose-600' : 'text-slate-900' }}">
                            {{ \App\Support\Money::format((string) $account->current_balance, $account->currency) }}
                        </p>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Resumen de presupuestos del mes --}}
    @if (! empty($budgetSummary['items']))
        <section class="mt-6">
            <div class="mb-3 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <h2 class="text-base font-semibold text-slate-900">Presupuestos de {{ $budgetSummary['monthLabel'] }}</h2>
                    @if ($budgetSummary['exceededCount'] > 0)
                        <span class="rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700">
                            {{ $budgetSummary['exceededCount'] }} excedido(s)
                        </span>
                    @endif
                    @if ($budgetSummary['warningCount'] > 0)
                        <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700">
                            {{ $budgetSummary['warningCount'] }} en alerta
                        </span>
                    @endif
                </div>
                <a href="{{ route('budgets.index') }}" class="text-xs font-semibold text-teal-700 hover:text-teal-800">Ver presupuestos &rarr;</a>
            </div>

            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach (array_slice($budgetSummary['items'], 0, 6) as $item)
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="truncate text-sm font-semibold text-slate-900">{{ $item['budget']->category?->full_name }}</span>
                            <span class="shrink-0 rounded-md px-2 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $item['status']->badgeClasses() }}">
                                {{ $item['percentage'] }}%
                            </span>
                        </div>
                        <div class="mt-2.5 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full {{ $item['status']->barClasses() }}" style="width: {{ $item['barWidth'] }}%"></div>
                        </div>
                        <p class="mt-2 text-xs text-slate-600">
                            {{ \App\Support\Money::format($item['spent'], $item['budget']->currency) }}
                            de {{ \App\Support\Money::format($item['limit'], $item['budget']->currency) }}
                        </p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Próximos pagos y cobros recurrentes (7 días) --}}
    @if ($upcomingRecurring->isNotEmpty())
        <section class="mt-6">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-base font-semibold text-slate-900">Próximos recurrentes (7 días)</h2>
                <a href="{{ route('recurring.index') }}" class="text-xs font-semibold text-teal-700 hover:text-teal-800">Gestionar recurrentes &rarr;</a>
            </div>

            <div class="divide-y divide-slate-100 rounded-2xl border border-amber-200/80 bg-white shadow-2xs">
                @foreach ($upcomingRecurring as $rec)
                    <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm">
                        <div class="min-w-0">
                            <p class="font-semibold text-slate-900">{{ $rec->description }}</p>
                            <p class="text-xs text-slate-500">
                                {{ $rec->next_run_date->format('d/m/Y') }} · {{ $rec->account?->name }} · {{ $rec->frequency->label() }}
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="font-semibold {{ $rec->type === \App\Enums\TransactionType::Income ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ \App\Support\Money::format((string) $rec->amount, $rec->currency) }}
                            </span>
                            <form method="POST" action="{{ route('recurring.execute', $rec) }}">
                                @csrf
                                <button type="submit" class="rounded-lg bg-teal-50 px-2.5 py-1 text-xs font-semibold text-teal-700 hover:bg-teal-100">
                                    Registrar ahora
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Metas de ahorro activas --}}
    @if ($activeGoals->isNotEmpty())
        <section class="mt-6">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-base font-semibold text-slate-900">Metas de ahorro</h2>
                <a href="{{ route('goals.index') }}" class="text-xs font-semibold text-teal-700 hover:text-teal-800">Ver todas las metas &rarr;</a>
            </div>
            <div class="grid gap-3 sm:grid-cols-3">
                @foreach ($activeGoals as $goal)
                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="truncate text-sm font-semibold text-slate-900">{{ $goal->name }}</span>
                            <span class="text-xs font-semibold text-slate-600">{{ $goal->progressPercentage() }}%</span>
                        </div>
                        <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full" style="width: {{ min(100.0, $goal->progressPercentage()) }}%; background-color: {{ $goal->color }}"></div>
                        </div>
                        <p class="mt-2 text-xs text-slate-600">
                            {{ \App\Support\Money::format((string) $goal->current_amount, $goal->currency) }}
                            de {{ \App\Support\Money::format((string) $goal->target_amount, $goal->currency) }}
                        </p>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Últimos movimientos con filtros --}}
    <section class="mt-8">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-base font-semibold text-slate-900">Últimos movimientos</h2>
            <a href="{{ route('transactions.index') }}" class="text-xs font-semibold text-teal-700 hover:text-teal-800">Ver historial completo &rarr;</a>
        </div>

        <form method="GET" action="{{ route('dashboard') }}" class="mb-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
                <div>
                    <label for="date_from" class="block text-xs font-medium text-slate-600">Desde</label>
                    <input
                        id="date_from"
                        name="date_from"
                        type="date"
                        value="{{ $filters['date_from'] ?? '' }}"
                        class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                    >
                </div>
                <div>
                    <label for="date_to" class="block text-xs font-medium text-slate-600">Hasta</label>
                    <input
                        id="date_to"
                        name="date_to"
                        type="date"
                        value="{{ $filters['date_to'] ?? '' }}"
                        class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                    >
                </div>
                <div>
                    <label for="account_id" class="block text-xs font-medium text-slate-600">Cuenta</label>
                    <select
                        id="account_id"
                        name="account_id"
                        class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                    >
                        <option value="">Todas</option>
                        @foreach ($filterAccounts as $acc)
                            <option value="{{ $acc->id }}" @selected((string) ($filters['account_id'] ?? '') === (string) $acc->id)>
                                {{ $acc->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="category_id" class="block text-xs font-medium text-slate-600">Categoría</label>
                    <select
                        id="category_id"
                        name="category_id"
                        class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                    >
                        <option value="">Todas</option>
                        @foreach ($filterCategories as $cat)
                            <option value="{{ $cat->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $cat->id)>
                                {{ $cat->full_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="type" class="block text-xs font-medium text-slate-600">Tipo</label>
                    <select
                        id="type"
                        name="type"
                        class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                    >
                        <option value="">Todos</option>
                        @foreach ($transactionTypes as $txType)
                            <option value="{{ $txType->value }}" @selected(($filters['type'] ?? '') === $txType->value)>
                                {{ $txType->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800">
                        Filtrar
                    </button>
                    <a href="{{ route('dashboard') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Limpiar
                    </a>
                </div>
            </div>
        </form>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xs">
            @if ($recentTransactions->isEmpty())
                <div class="p-8 text-center text-sm text-slate-500">
                    No hay movimientos que coincidan con los filtros actuales.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Fecha</th>
                                <th class="px-4 py-3">Descripción</th>
                                <th class="px-4 py-3">Cuenta</th>
                                <th class="px-4 py-3">Categoría</th>
                                <th class="px-4 py-3 text-right">Monto</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($recentTransactions as $tx)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $tx->transaction_date->format('d/m/Y') }}</td>
                                    <td class="px-4 py-3">
                                        <a href="{{ route('transactions.edit', $tx) }}" class="font-medium text-slate-900 hover:text-teal-700">
                                            {{ $tx->description }}
                                        </a>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-slate-700">
                                        @if ($tx->type === \App\Enums\TransactionType::Transfer)
                                            {{ $tx->account?->name }} &rarr; {{ $tx->destinationAccount?->name }}
                                        @else
                                            {{ $tx->account?->name }}
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                                        @if ($tx->category)
                                            <span class="inline-flex items-center gap-1.5">
                                                <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $tx->category->color }}"></span>
                                                <span>{{ $tx->category->full_name }}</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $tx->type->badgeClasses() }}">
                                                {{ $tx->type->label() }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-semibold {{ match($tx->type) {
                                        \App\Enums\TransactionType::Income => 'text-emerald-700',
                                        \App\Enums\TransactionType::Expense => 'text-rose-700',
                                        \App\Enums\TransactionType::Transfer => 'text-indigo-700',
                                    } }}">
                                        @if ($tx->type === \App\Enums\TransactionType::Income)+@elseif ($tx->type === \App\Enums\TransactionType::Expense)-@endif{{ \App\Support\Money::format((string) $tx->amount, $tx->currency) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>
@endsection
