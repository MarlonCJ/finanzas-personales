@extends('layouts.app')

@section('title', 'Movimientos — '.config('app.name'))
@section('header', 'Movimientos')
@section('subheader', 'Historial completo de ingresos, gastos y transferencias entre cuentas.')

@section('actions')
    <a
        href="{{ route('transactions.import.form') }}"
        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-700 shadow-2xs transition hover:bg-slate-50"
    >
        <span>Importar CSV</span>
    </a>
    <a
        href="{{ route('transactions.export', request()->query()) }}"
        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-700 shadow-2xs transition hover:bg-slate-50"
    >
        <span>Exportar CSV</span>
    </a>
    <a
        href="{{ route('transactions.create') }}"
        class="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-teal-800"
    >
        <span>+ Nuevo movimiento</span>
    </a>
@endsection

@section('content')
    {{-- Filtros --}}
    <form method="GET" action="{{ route('transactions.index') }}" class="mb-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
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
                    @foreach ($accounts as $account)
                        <option value="{{ $account->id }}" @selected((string) ($filters['account_id'] ?? '') === (string) $account->id)>
                            {{ $account->name }}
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
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>
                            {{ $category->full_name }}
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
                <button
                    type="submit"
                    class="flex-1 rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-800"
                >
                    Filtrar
                </button>
                <a
                    href="{{ route('transactions.index') }}"
                    class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >
                    Limpiar
                </a>
            </div>
        </div>
    </form>

    {{-- Listado --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xs">
        @if ($transactions->isEmpty())
            <div class="p-10 text-center">
                <h2 class="text-base font-semibold text-slate-900">No se encontraron movimientos</h2>
                <p class="mt-1 text-sm text-slate-500">Prueba ajustando los filtros o registra un nuevo movimiento.</p>
                <a
                    href="{{ route('transactions.create') }}"
                    class="mt-4 inline-flex items-center rounded-xl bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800"
                >
                    + Registrar movimiento
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Fecha</th>
                            <th class="px-4 py-3">Descripción</th>
                            <th class="px-4 py-3">Tipo</th>
                            <th class="px-4 py-3">Cuenta</th>
                            <th class="px-4 py-3">Categoría</th>
                            <th class="px-4 py-3 text-right">Monto</th>
                            <th class="px-4 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($transactions as $tx)
                            <tr class="hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-4 py-3 text-slate-600">
                                    {{ $tx->transaction_date->format('d/m/Y') }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900">{{ $tx->description }}</div>
                                    @if ($tx->reference)
                                        <div class="text-xs text-slate-500">Ref: {{ $tx->reference }}</div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $tx->type->badgeClasses() }}">
                                        {{ $tx->type->label() }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">
                                    @if ($tx->type === \App\Enums\TransactionType::Transfer)
                                        <span>{{ $tx->account?->name }}</span>
                                        <span class="mx-1 text-slate-400">&rarr;</span>
                                        <span class="font-medium">{{ $tx->destinationAccount?->name }}</span>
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
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-semibold {{ match($tx->type) {
                                    \App\Enums\TransactionType::Income => 'text-emerald-700',
                                    \App\Enums\TransactionType::Expense => 'text-rose-700',
                                    \App\Enums\TransactionType::Transfer => 'text-indigo-700',
                                } }}">
                                    @if ($tx->type === \App\Enums\TransactionType::Income)+@elseif ($tx->type === \App\Enums\TransactionType::Expense)-@endif{{ \App\Support\Money::format((string) $tx->amount, $tx->currency) }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        @if ($tx->attachment_path)
                                            <a
                                                href="{{ route('transactions.attachment', $tx) }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                title="Ver comprobante"
                                                class="text-xs font-semibold text-teal-700 hover:underline"
                                            >
                                                Adjunto
                                            </a>
                                        @endif
                                        <a href="{{ route('transactions.edit', $tx) }}" class="text-xs font-semibold text-slate-600 hover:text-teal-700">Editar</a>
                                        <form method="POST" action="{{ route('transactions.destroy', $tx) }}" onsubmit="return confirm('¿Eliminar este movimiento y revertir su saldo?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-800">Eliminar</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($transactions->hasPages())
                <div class="border-t border-slate-100 px-4 py-3">
                    {{ $transactions->links() }}
                </div>
            @endif
        @endif
    </div>
@endsection
