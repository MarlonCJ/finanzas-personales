@extends('layouts.app')

@section('title', 'Categorías — '.config('app.name'))
@section('header', 'Categorías')
@section('subheader', 'Organiza tus ingresos y gastos con íconos, colores y subcategorías.')

@section('actions')
    <a
        href="{{ route('categories.create') }}"
        class="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-teal-800"
    >
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
        </svg>
        <span>Nueva categoría</span>
    </a>
@endsection

@section('content')
    @php
        $totalExpenseSubs = $expenseCategories->sum(fn ($c) => $c->children->count());
        $totalIncomeSubs = $incomeCategories->sum(fn ($c) => $c->children->count());
        $totalAll = $expenseCategories->count() + $incomeCategories->count();
    @endphp

    <div
        x-data="{
            tab: 'all',
            search: '',
            matches(text) {
                const q = this.search.trim().toLowerCase();
                return q === '' || text.toLowerCase().includes(q);
            }
        }"
        class="space-y-6"
    >
        {{-- Barra superior: Filtros por tipo + Buscador instantáneo --}}
        <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs sm:flex-row sm:items-center sm:justify-between">
            <div class="inline-flex flex-wrap items-center gap-1.5 rounded-xl bg-slate-100 p-1">
                <button
                    type="button"
                    @click="tab = 'all'"
                    :class="tab === 'all' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                    class="rounded-lg px-3.5 py-1.5 text-xs font-semibold transition"
                >
                    Todas ({{ $totalAll }})
                </button>
                <button
                    type="button"
                    @click="tab = 'expense'"
                    :class="tab === 'expense' ? 'bg-white text-rose-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                    class="rounded-lg px-3.5 py-1.5 text-xs font-semibold transition"
                >
                    Gastos ({{ $expenseCategories->count() }})
                </button>
                <button
                    type="button"
                    @click="tab = 'income'"
                    :class="tab === 'income' ? 'bg-white text-emerald-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900'"
                    class="rounded-lg px-3.5 py-1.5 text-xs font-semibold transition"
                >
                    Ingresos ({{ $incomeCategories->count() }})
                </button>
            </div>

            <div class="relative w-full sm:w-72">
                <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m0 0A7.5 7.5 0 1 0 6.05 6.05a7.5 7.5 0 0 0 10.6 10.6Z" />
                </svg>
                <input
                    type="search"
                    x-model="search"
                    placeholder="Buscar categoría o subcategoría..."
                    class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2 pr-3 pl-9 text-sm text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:outline-none"
                >
            </div>
        </div>

        {{-- SECCIÓN: GASTOS --}}
        <section x-show="tab === 'all' || tab === 'expense'" class="space-y-3.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-rose-50 text-rose-600">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6 9 12.75l4.286-4.286a11.948 11.948 0 0 1 4.306 6.43l.776 2.898m0 0 3.182-5.511m-3.182 5.51-5.511-3.181" />
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Categorías de Gasto</h2>
                        <p class="text-xs text-slate-500">
                            {{ $expenseCategories->count() }} principales · {{ $totalExpenseSubs }} {{ $totalExpenseSubs === 1 ? 'subcategoría' : 'subcategorías' }}
                        </p>
                    </div>
                </div>
                <a
                    href="{{ route('categories.create', ['type' => 'expense']) }}"
                    class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                >
                    + Nuevo gasto
                </a>
            </div>

            @if ($expenseCategories->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
                    No hay categorías de gasto registradas.
                </div>
            @else
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($expenseCategories as $category)
                        @php
                            $searchBlob = $category->name.' '.$category->children->pluck('name')->implode(' ');
                            $color = $category->color ?: '#64748b';
                        @endphp
                        <article
                            x-show="matches(@js($searchBlob))"
                            class="group flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs transition hover:border-slate-300 hover:shadow-sm"
                        >
                            <div>
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span
                                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl ring-1 ring-inset ring-black/5"
                                            style="background-color: {{ $color }}1a; color: {{ $color }};"
                                        >
                                            <x-category-icon :name="$category->icon" class="h-5 w-5" />
                                        </span>
                                        <div class="min-w-0">
                                            <h3 class="truncate text-sm font-bold text-slate-900 {{ $category->is_active ? '' : 'line-through text-slate-400' }}">
                                                {{ $category->name }}
                                            </h3>
                                            <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[11px] text-slate-500">
                                                @if ($category->children->isNotEmpty())
                                                    <span>{{ $category->children->count() }} {{ $category->children->count() === 1 ? 'subcategoría' : 'subcategorías' }}</span>
                                                @else
                                                    <span>Sin subcategorías</span>
                                                @endif
                                                @if (($category->transactions_count ?? 0) > 0)
                                                    <span>· {{ $category->transactions_count }} mov.</span>
                                                @endif
                                                @if (! $category->is_active)
                                                    <span class="rounded-full bg-slate-100 px-1.5 py-0.5 font-semibold text-slate-500">Inactiva</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex shrink-0 items-center gap-1">
                                        <a
                                            href="{{ route('categories.create', ['type' => 'expense', 'parent_id' => $category->id]) }}"
                                            title="Agregar subcategoría"
                                            class="rounded-lg p-1.5 text-slate-400 transition hover:bg-teal-50 hover:text-teal-700"
                                        >
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                            </svg>
                                        </a>
                                        <a
                                            href="{{ route('categories.edit', $category) }}"
                                            title="Editar categoría"
                                            class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                        >
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z" />
                                            </svg>
                                        </a>
                                        <form method="POST" action="{{ route('categories.destroy', $category) }}" onsubmit="return confirm('¿Eliminar esta categoría?');">
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                title="Eliminar categoría"
                                                class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                            >
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                @if ($category->children->isNotEmpty())
                                    <ul class="mt-3.5 space-y-1.5 rounded-xl bg-slate-50/80 p-2.5">
                                        @foreach ($category->children as $child)
                                            @php $childColor = $child->color ?: $color; @endphp
                                            <li class="flex items-center justify-between gap-2 rounded-lg px-2 py-1.5 transition hover:bg-white">
                                                <div class="flex min-w-0 items-center gap-2">
                                                    <span
                                                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg"
                                                        style="background-color: {{ $childColor }}1a; color: {{ $childColor }};"
                                                    >
                                                        <x-category-icon :name="$child->icon ?: $category->icon" class="h-3.5 w-3.5" />
                                                    </span>
                                                    <span class="truncate text-xs font-medium text-slate-700 {{ $child->is_active ? '' : 'line-through text-slate-400' }}">
                                                        {{ $child->name }}
                                                    </span>
                                                </div>
                                                <div class="flex shrink-0 items-center gap-1">
                                                    <a
                                                        href="{{ route('categories.edit', $child) }}"
                                                        title="Editar subcategoría"
                                                        class="rounded p-1 text-slate-400 transition hover:text-teal-700"
                                                    >
                                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z" />
                                                        </svg>
                                                    </a>
                                                    <form method="POST" action="{{ route('categories.destroy', $child) }}" onsubmit="return confirm('¿Eliminar esta subcategoría?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button
                                                            type="submit"
                                                            title="Eliminar subcategoría"
                                                            class="rounded p-1 text-slate-400 transition hover:text-rose-600"
                                                        >
                                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                                            </svg>
                                                        </button>
                                                    </form>
                                                </div>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- SECCIÓN: INGRESOS --}}
        <section x-show="tab === 'all' || tab === 'income'" class="space-y-3.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18 9 11.25l4.306 4.306a11.95 11.95 0 0 1 5.814-5.518l2.74-1.22m0 0-5.94-2.281m5.94 2.28-2.28 5.941" />
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Categorías de Ingreso</h2>
                        <p class="text-xs text-slate-500">
                            {{ $incomeCategories->count() }} principales · {{ $totalIncomeSubs }} {{ $totalIncomeSubs === 1 ? 'subcategoría' : 'subcategorías' }}
                        </p>
                    </div>
                </div>
                <a
                    href="{{ route('categories.create', ['type' => 'income']) }}"
                    class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                >
                    + Nuevo ingreso
                </a>
            </div>

            @if ($incomeCategories->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
                    No hay categorías de ingreso registradas.
                </div>
            @else
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($incomeCategories as $category)
                        @php
                            $searchBlob = $category->name.' '.$category->children->pluck('name')->implode(' ');
                            $color = $category->color ?: '#059669';
                        @endphp
                        <article
                            x-show="matches(@js($searchBlob))"
                            class="group flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs transition hover:border-slate-300 hover:shadow-sm"
                        >
                            <div>
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <span
                                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl ring-1 ring-inset ring-black/5"
                                            style="background-color: {{ $color }}1a; color: {{ $color }};"
                                        >
                                            <x-category-icon :name="$category->icon" class="h-5 w-5" />
                                        </span>
                                        <div class="min-w-0">
                                            <h3 class="truncate text-sm font-bold text-slate-900 {{ $category->is_active ? '' : 'line-through text-slate-400' }}">
                                                {{ $category->name }}
                                            </h3>
                                            <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[11px] text-slate-500">
                                                @if ($category->children->isNotEmpty())
                                                    <span>{{ $category->children->count() }} {{ $category->children->count() === 1 ? 'subcategoría' : 'subcategorías' }}</span>
                                                @else
                                                    <span>Sin subcategorías</span>
                                                @endif
                                                @if (($category->transactions_count ?? 0) > 0)
                                                    <span>· {{ $category->transactions_count }} mov.</span>
                                                @endif
                                                @if (! $category->is_active)
                                                    <span class="rounded-full bg-slate-100 px-1.5 py-0.5 font-semibold text-slate-500">Inactiva</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex shrink-0 items-center gap-1">
                                        <a
                                            href="{{ route('categories.create', ['type' => 'income', 'parent_id' => $category->id]) }}"
                                            title="Agregar subcategoría"
                                            class="rounded-lg p-1.5 text-slate-400 transition hover:bg-teal-50 hover:text-teal-700"
                                        >
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                            </svg>
                                        </a>
                                        <a
                                            href="{{ route('categories.edit', $category) }}"
                                            title="Editar categoría"
                                            class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                        >
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z" />
                                            </svg>
                                        </a>
                                        <form method="POST" action="{{ route('categories.destroy', $category) }}" onsubmit="return confirm('¿Eliminar esta categoría?');">
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                title="Eliminar categoría"
                                                class="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                            >
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                @if ($category->children->isNotEmpty())
                                    <ul class="mt-3.5 space-y-1.5 rounded-xl bg-slate-50/80 p-2.5">
                                        @foreach ($category->children as $child)
                                            @php $childColor = $child->color ?: $color; @endphp
                                            <li class="flex items-center justify-between gap-2 rounded-lg px-2 py-1.5 transition hover:bg-white">
                                                <div class="flex min-w-0 items-center gap-2">
                                                    <span
                                                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg"
                                                        style="background-color: {{ $childColor }}1a; color: {{ $childColor }};"
                                                    >
                                                        <x-category-icon :name="$child->icon ?: $category->icon" class="h-3.5 w-3.5" />
                                                    </span>
                                                    <span class="truncate text-xs font-medium text-slate-700 {{ $child->is_active ? '' : 'line-through text-slate-400' }}">
                                                        {{ $child->name }}
                                                    </span>
                                                </div>
                                                <div class="flex shrink-0 items-center gap-1">
                                                    <a
                                                        href="{{ route('categories.edit', $child) }}"
                                                        title="Editar subcategoría"
                                                        class="rounded p-1 text-slate-400 transition hover:text-teal-700"
                                                    >
                                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z" />
                                                        </svg>
                                                    </a>
                                                    <form method="POST" action="{{ route('categories.destroy', $child) }}" onsubmit="return confirm('¿Eliminar esta subcategoría?');">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button
                                                            type="submit"
                                                            title="Eliminar subcategoría"
                                                            class="rounded p-1 text-slate-400 transition hover:text-rose-600"
                                                        >
                                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                                            </svg>
                                                        </button>
                                                    </form>
                                                </div>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
