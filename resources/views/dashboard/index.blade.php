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
