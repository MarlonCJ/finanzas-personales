@extends('layouts.app')

@section('title', 'Categorías — '.config('app.name'))
@section('header', 'Categorías')
@section('subheader', 'Organiza tus ingresos y gastos en categorías y subcategorías.')

@section('actions')
    <a
        href="{{ route('categories.create') }}"
        class="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-teal-800"
    >
        <span>+ Nueva categoría</span>
    </a>
@endsection

@section('content')
    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Categorías de Gasto --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-base font-semibold text-slate-900">Gastos</h2>
                <span class="rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-semibold text-rose-700">
                    {{ $expenseCategories->count() }} principales
                </span>
            </div>

            @if ($expenseCategories->isEmpty())
                <p class="text-sm text-slate-500">No hay categorías de gasto registradas.</p>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($expenseCategories as $category)
                        <li class="py-3">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="h-3.5 w-3.5 shrink-0 rounded-full" style="background-color: {{ $category->color }}"></span>
                                    <span class="truncate text-sm font-semibold text-slate-900 {{ $category->is_active ? '' : 'line-through text-slate-400' }}">
                                        {{ $category->name }}
                                    </span>
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    <a href="{{ route('categories.edit', $category) }}" class="text-xs font-semibold text-slate-600 hover:text-teal-700">Editar</a>
                                    <form method="POST" action="{{ route('categories.destroy', $category) }}" onsubmit="return confirm('¿Eliminar esta categoría?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-800">Eliminar</button>
                                    </form>
                                </div>
                            </div>

                            @if ($category->children->isNotEmpty())
                                <ul class="mt-2 ml-6 space-y-1.5 border-l border-slate-200 pl-3">
                                    @foreach ($category->children as $child)
                                        <li class="flex items-center justify-between gap-3 text-sm">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background-color: {{ $child->color }}"></span>
                                                <span class="truncate text-slate-700 {{ $child->is_active ? '' : 'line-through text-slate-400' }}">
                                                    {{ $child->name }}
                                                </span>
                                            </div>
                                            <div class="flex shrink-0 items-center gap-2">
                                                <a href="{{ route('categories.edit', $child) }}" class="text-xs font-medium text-slate-500 hover:text-teal-700">Editar</a>
                                                <form method="POST" action="{{ route('categories.destroy', $child) }}" onsubmit="return confirm('¿Eliminar esta subcategoría?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-800">Eliminar</button>
                                                </form>
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Categorías de Ingreso --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-base font-semibold text-slate-900">Ingresos</h2>
                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">
                    {{ $incomeCategories->count() }} principales
                </span>
            </div>

            @if ($incomeCategories->isEmpty())
                <p class="text-sm text-slate-500">No hay categorías de ingreso registradas.</p>
            @else
                <ul class="divide-y divide-slate-100">
                    @foreach ($incomeCategories as $category)
                        <li class="py-3">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="h-3.5 w-3.5 shrink-0 rounded-full" style="background-color: {{ $category->color }}"></span>
                                    <span class="truncate text-sm font-semibold text-slate-900 {{ $category->is_active ? '' : 'line-through text-slate-400' }}">
                                        {{ $category->name }}
                                    </span>
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    <a href="{{ route('categories.edit', $category) }}" class="text-xs font-semibold text-slate-600 hover:text-teal-700">Editar</a>
                                    <form method="POST" action="{{ route('categories.destroy', $category) }}" onsubmit="return confirm('¿Eliminar esta categoría?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-rose-600 hover:text-rose-800">Eliminar</button>
                                    </form>
                                </div>
                            </div>

                            @if ($category->children->isNotEmpty())
                                <ul class="mt-2 ml-6 space-y-1.5 border-l border-slate-200 pl-3">
                                    @foreach ($category->children as $child)
                                        <li class="flex items-center justify-between gap-3 text-sm">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background-color: {{ $child->color }}"></span>
                                                <span class="truncate text-slate-700 {{ $child->is_active ? '' : 'line-through text-slate-400' }}">
                                                    {{ $child->name }}
                                                </span>
                                            </div>
                                            <div class="flex shrink-0 items-center gap-2">
                                                <a href="{{ route('categories.edit', $child) }}" class="text-xs font-medium text-slate-500 hover:text-teal-700">Editar</a>
                                                <form method="POST" action="{{ route('categories.destroy', $child) }}" onsubmit="return confirm('¿Eliminar esta subcategoría?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-xs font-medium text-rose-600 hover:text-rose-800">Eliminar</button>
                                                </form>
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
