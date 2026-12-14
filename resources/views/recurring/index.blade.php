@extends('layouts.app')

@section('title', 'Recurrentes — '.config('app.name'))
@section('header', 'Pagos e ingresos recurrentes')
@section('subheader', 'Gestiona suscripciones, arriendo, servicios y cobros fijos con registro automático o en un clic.')

@section('actions')
    <a
        href="{{ route('recurring.create') }}"
        class="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-teal-800"
    >
        <span>+ Nuevo recurrente</span>
    </a>
@endsection

@section('content')
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Gastos fijos mensuales (est.)</p>
            <p class="mt-2 text-2xl font-bold text-rose-700">
                -{{ \App\Support\Money::format($monthlyExpenseEstimate, $defaultCurrency) }}
            </p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Ingresos fijos mensuales (est.)</p>
            <p class="mt-2 text-2xl font-bold text-emerald-700">
                +{{ \App\Support\Money::format($monthlyIncomeEstimate, $defaultCurrency) }}
            </p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Próximos 7 días</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $dueSoonCount }}</p>
            <p class="mt-1 text-xs text-slate-500">Programados o vencidos por registrar</p>
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xs">
        @if ($items->isEmpty())
            <div class="p-10 text-center">
                <h2 class="text-base font-semibold text-slate-900">Aún no tienes movimientos recurrentes</h2>
                <p class="mt-1 text-sm text-slate-500">Programa tu arriendo, suscripciones, salario o transferencias periódicas.</p>
                <a
                    href="{{ route('recurring.create') }}"
                    class="mt-4 inline-flex items-center rounded-xl bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800"
                >
                    + Crear primer recurrente
                </a>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Descripción</th>
                            <th class="px-4 py-3">Frecuencia</th>
                            <th class="px-4 py-3">Próxima fecha</th>
                            <th class="px-4 py-3">Cuenta / Categoría</th>
                            <th class="px-4 py-3 text-right">Monto</th>
                            <th class="px-4 py-3 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($items as $item)
                            @php
                                $isDue = $item->is_active && $item->next_run_date->lte(now()->endOfDay());
                            @endphp
                            <tr class="{{ $item->is_active ? 'hover:bg-slate-50/70' : 'bg-slate-50/60 opacity-65' }}">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <span class="font-semibold text-slate-900">{{ $item->description }}</span>
                                        @if (! $item->is_active)
                                            <span class="rounded-full bg-slate-200 px-2 py-0.5 text-xs font-medium text-slate-700">Pausado</span>
                                        @elseif ($item->auto_create)
                                            <span class="rounded-full bg-teal-50 px-2 py-0.5 text-xs font-medium text-teal-700">Automático</span>
                                        @else
                                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">Recordatorio</span>
                                        @endif
                                    </div>
                                    <span class="mt-1 inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $item->type->badgeClasses() }}">
                                        {{ $item->type->label() }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-slate-700">
                                    {{ $item->frequency->label() }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <span class="{{ $isDue ? 'font-semibold text-amber-700' : 'text-slate-700' }}">
                                        {{ $item->next_run_date->format('d/m/Y') }}
                                    </span>
                                    @if ($isDue)
                                        <div class="text-xs font-medium text-amber-600">Pendiente hoy / vencido</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-600">
                                    <div class="font-medium text-slate-800">
                                        @if ($item->type === \App\Enums\TransactionType::Transfer)
                                            {{ $item->account?->name }} &rarr; {{ $item->destinationAccount?->name }}
                                        @else
                                            {{ $item->account?->name }}
                                        @endif
                                    </div>
                                    @if ($item->category)
                                        <div class="text-xs text-slate-500">{{ $item->category->full_name }}</div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-semibold {{ match($item->type) {
                                    \App\Enums\TransactionType::Income => 'text-emerald-700',
                                    \App\Enums\TransactionType::Expense => 'text-rose-700',
                                    \App\Enums\TransactionType::Transfer => 'text-indigo-700',
                                } }}">
                                    @if ($item->type === \App\Enums\TransactionType::Income)+@elseif ($item->type === \App\Enums\TransactionType::Expense)-@endif{{ \App\Support\Money::format((string) $item->amount, $item->currency) }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        @if ($item->is_active)
                                            <form method="POST" action="{{ route('recurring.execute', $item) }}">
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="rounded-lg bg-teal-50 px-2.5 py-1 text-xs font-semibold text-teal-700 hover:bg-teal-100"
                                                >
                                                    Registrar ahora
                                                </button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('recurring.toggle', $item) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="text-xs font-semibold text-slate-600 hover:text-slate-900">
                                                {{ $item->is_active ? 'Pausar' : 'Reanudar' }}
                                            </button>
                                        </form>
                                        <a href="{{ route('recurring.edit', $item) }}" class="text-xs font-semibold text-slate-600 hover:text-teal-700">Editar</a>
                                        <form method="POST" action="{{ route('recurring.destroy', $item) }}" onsubmit="return confirm('¿Eliminar este movimiento recurrente?');">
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
        @endif
    </div>
@endsection
