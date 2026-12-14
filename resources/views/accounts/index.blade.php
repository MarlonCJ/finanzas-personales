@extends('layouts.app')

@section('title', 'Cuentas — '.config('app.name'))
@section('header', 'Cuentas')
@section('subheader', 'Administra tus cuentas de efectivo, bancos, billeteras digitales y tarjetas.')

@section('actions')
    <a
        href="{{ route('accounts.create') }}"
        class="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-teal-800"
    >
        <span>+ Nueva cuenta</span>
    </a>
@endsection

@section('content')
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Saldo consolidado (cuentas activas)</p>
        <p class="mt-1.5 text-3xl font-bold tracking-tight text-slate-900">
            {{ \App\Support\Money::format($totalBalance, $defaultCurrency) }}
        </p>
    </div>

    @if ($accounts->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
            <h2 class="text-base font-semibold text-slate-900">Aún no tienes cuentas registradas</h2>
            <p class="mt-1 text-sm text-slate-500">Crea tu primera cuenta (efectivo, banco, Nequi, tarjeta, etc.) para empezar a registrar movimientos.</p>
            <a
                href="{{ route('accounts.create') }}"
                class="mt-4 inline-flex items-center rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800"
            >
                Crear primera cuenta
            </a>
        </div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($accounts as $account)
                <article class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs {{ $account->is_active ? '' : 'opacity-65' }}">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <span
                                    class="h-10 w-10 shrink-0 rounded-xl flex items-center justify-center text-white text-sm font-bold"
                                    style="background-color: {{ $account->color }}"
                                >
                                    {{ strtoupper(mb_substr($account->name, 0, 2)) }}
                                </span>
                                <div class="min-w-0">
                                    <h2 class="truncate text-base font-semibold text-slate-900">{{ $account->name }}</h2>
                                    <span class="mt-0.5 inline-flex items-center rounded-md px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $account->type->badgeClasses() }}">
                                        {{ $account->type->label() }}
                                    </span>
                                </div>
                            </div>

                            @if (! $account->is_active)
                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">
                                    Inactiva
                                </span>
                            @endif
                        </div>

                        <div class="mt-5">
                            <p class="text-xs font-medium text-slate-500">Saldo actual</p>
                            <p class="mt-0.5 text-2xl font-bold tracking-tight {{ \App\Support\Money::toCents((string) $account->current_balance) < 0 ? 'text-rose-600' : 'text-slate-900' }}">
                                {{ \App\Support\Money::format((string) $account->current_balance, $account->currency) }}
                            </p>
                            <p class="mt-1 text-xs text-slate-500">
                                Saldo inicial: {{ \App\Support\Money::format((string) $account->initial_balance, $account->currency) }} · {{ $account->currency }}
                            </p>
                        </div>

                        @if ($account->type === \App\Enums\AccountType::CreditCard && $account->credit_limit !== null)
                            <div class="mt-3 rounded-lg bg-amber-50/70 px-3 py-2 text-xs text-amber-900">
                                Cupo: {{ \App\Support\Money::format((string) $account->credit_limit, $account->currency) }}
                                @if ($account->billing_day)
                                    · Corte día {{ $account->billing_day }}
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="mt-5 flex items-center justify-end gap-2 border-t border-slate-100 pt-3">
                        <a
                            href="{{ route('accounts.edit', $account) }}"
                            class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                        >
                            Editar
                        </a>
                        <form
                            method="POST"
                            action="{{ route('accounts.destroy', $account) }}"
                            onsubmit="return confirm('¿Seguro que deseas eliminar esta cuenta?');"
                        >
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-50"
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
