@extends('layouts.app')

@section('title', 'Gráficos y Análisis — '.config('app.name'))
@section('header', 'Gráficos y Análisis')
@section('subheader', 'Trazabilidad financiera ('.$rangeLabel.'), balance positivo/negativo y recomendaciones.')

@section('actions')
    <div class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-white p-1 shadow-2xs">
        @foreach ([3 => '3 meses', 6 => '6 meses', 12 => '12 meses'] as $m => $label)
            <a
                href="{{ route('analytics.index', ['meses' => $m]) }}"
                class="rounded-lg px-3 py-1.5 text-xs font-semibold transition {{ $months === $m ? 'bg-teal-700 text-white shadow-2xs' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
            >
                {{ $label }}
            </a>
        @endforeach
    </div>
@endsection

@section('content')
    @php
        $healthColors = [
            'excellent' => ['ring' => '#059669', 'badge' => 'bg-emerald-50 text-emerald-700', 'border' => 'border-emerald-200'],
            'positive'  => ['ring' => '#0d9488', 'badge' => 'bg-teal-50 text-teal-700', 'border' => 'border-teal-200'],
            'warning'   => ['ring' => '#d97706', 'badge' => 'bg-amber-50 text-amber-700', 'border' => 'border-amber-200'],
            'negative'  => ['ring' => '#e11d48', 'badge' => 'bg-rose-50 text-rose-700', 'border' => 'border-rose-200'],
            'neutral'   => ['ring' => '#64748b', 'badge' => 'bg-slate-100 text-slate-600', 'border' => 'border-slate-200'],
        ][$health['status']] ?? ['ring' => '#64748b', 'badge' => 'bg-slate-100 text-slate-600', 'border' => 'border-slate-200'];

        $scoreCircumference = 2 * pi() * 26;
        $scoreOffset = $scoreCircumference * (1 - ($health['score'] / 100));

        // Precalcular segmentos del Donut SVG para Gastos e Ingresos
        $buildDonutSegments = static function (array $items): array {
            $circ = 2 * pi() * 40;
            $offset = 0.0;
            $segments = [];
            foreach (array_slice($items, 0, 8) as $item) {
                $len = $circ * ($item['percentage'] / 100);
                $segments[] = [
                    'name' => $item['name'],
                    'color' => $item['color'],
                    'percentage' => $item['percentage'],
                    'formatted' => $item['formatted'],
                    'dash' => number_format($len, 2, '.', '').' '.number_format($circ, 2, '.', ''),
                    'offset' => number_format(-$offset, 2, '.', ''),
                ];
                $offset += $len;
            }
            return $segments;
        };

        $expenseDonut = $buildDonutSegments($expenseByCategory);
        $incomeDonut = $buildDonutSegments($incomeByCategory);
    @endphp

    <div
        x-data='{
            seriesMode: "all",
            donutMode: "expense",
            selectedMonthIdx: {{ max(0, count($monthlySeries) - 1) }},
            series: @json($monthlySeries),
            get activeMonth() {
                return this.series[this.selectedMonthIdx] || null;
            }
        }'
        class="space-y-6"
    >
        {{-- 1. BANNER DE SALUD FINANCIERA (POSITIVAS VS NEGATIVAS) --}}
        <section class="rounded-2xl border {{ $healthColors['border'] }} bg-white p-5 shadow-2xs">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-4">
                    <div class="relative flex h-16 w-16 shrink-0 items-center justify-center">
                        <svg class="h-16 w-16 -rotate-90" viewBox="0 0 64 64">
                            <circle cx="32" cy="32" r="26" fill="none" stroke="currentColor" stroke-width="6" class="text-slate-100" />
                            <circle
                                cx="32"
                                cy="32"
                                r="26"
                                fill="none"
                                stroke="{{ $healthColors['ring'] }}"
                                stroke-width="6"
                                stroke-linecap="round"
                                stroke-dasharray="{{ number_format($scoreCircumference, 2, '.', '') }}"
                                stroke-dashoffset="{{ number_format($scoreOffset, 2, '.', '') }}"
                            />
                        </svg>
                        <span class="absolute text-sm font-extrabold text-slate-900">{{ $health['score'] }}</span>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $healthColors['badge'] }}">
                                {{ $health['badge'] }}
                            </span>
                            <span class="text-xs text-slate-500">Puntaje financiero (0–100)</span>
                        </div>
                        <h2 class="mt-1 text-base font-bold text-slate-900">{{ $health['title'] }}</h2>
                        <p class="mt-0.5 text-xs text-slate-600">{{ $health['description'] }}</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 sm:flex-col sm:items-end">
                    <div class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700">
                        <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                        {{ $summary['positive_months'] }} {{ $summary['positive_months'] === 1 ? 'mes positivo' : 'meses positivos' }}
                    </div>
                    <div class="inline-flex items-center gap-1.5 rounded-xl bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700">
                        <span class="h-2 w-2 rounded-full bg-rose-500"></span>
                        {{ $summary['negative_months'] }} {{ $summary['negative_months'] === 1 ? 'mes negativo' : 'meses negativos' }}
                    </div>
                </div>
            </div>
        </section>

        {{-- 2. TARJETAS KPI DEL PERIODO --}}
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Ingresos ({{ $months }}M)</p>
                <p class="mt-2 text-2xl font-bold text-emerald-600">+{{ \App\Support\Money::format($summary['total_income'], $defaultCurrency) }}</p>
                <p class="mt-1 text-xs text-slate-500">Prom. {{ \App\Support\Money::format($summary['avg_monthly_income'], $defaultCurrency) }} / mes</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Gastos ({{ $months }}M)</p>
                <p class="mt-2 text-2xl font-bold text-rose-600">-{{ \App\Support\Money::format($summary['total_expense'], $defaultCurrency) }}</p>
                <p class="mt-1 text-xs text-slate-500">Prom. {{ \App\Support\Money::format($summary['avg_monthly_expense'], $defaultCurrency) }} / mes</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Ahorro Neto</p>
                <p class="mt-2 text-2xl font-bold {{ $summary['net_is_positive'] ? 'text-teal-700' : 'text-rose-600' }}">
                    {{ $summary['net_is_positive'] ? '+' : '' }}{{ \App\Support\Money::format($summary['net_savings'], $defaultCurrency) }}
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    Tasa de ahorro: <strong class="{{ $summary['savings_rate'] >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">{{ $summary['savings_rate'] }}%</strong>
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <div class="flex items-center justify-between">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Metas de ahorro</p>
                    <span class="rounded-full bg-teal-50 px-2 py-0.5 text-xs font-bold text-teal-700">{{ $summary['goals_progress_pct'] }}%</span>
                </div>
                <p class="mt-2 text-2xl font-bold text-slate-900">{{ \App\Support\Money::format($summary['goals_saved'], $defaultCurrency) }}</p>
                <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full bg-teal-600 transition-all" style="width: {{ $summary['goals_progress_pct'] }}%"></div>
                </div>
            </div>
        </section>

        {{-- 3. GRÁFICO PRINCIPAL: TRAZABILIDAD MENSUAL --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
            <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Trazabilidad mensual</h2>
                    <p class="text-xs text-slate-500">Haz clic o pasa el cursor sobre cualquier mes para ver el detalle exacto.</p>
                </div>

                <div class="inline-flex flex-wrap items-center gap-1 rounded-xl bg-slate-100 p-1">
                    <button type="button" @click="seriesMode = 'all'" :class="seriesMode === 'all' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-600'" class="rounded-lg px-3 py-1.5 text-xs font-semibold transition">Ingresos vs Gastos</button>
                    <button type="button" @click="seriesMode = 'income'" :class="seriesMode === 'income' ? 'bg-white text-emerald-700 shadow-2xs' : 'text-slate-600'" class="rounded-lg px-3 py-1.5 text-xs font-semibold transition">Ingresos</button>
                    <button type="button" @click="seriesMode = 'expense'" :class="seriesMode === 'expense' ? 'bg-white text-rose-700 shadow-2xs' : 'text-slate-600'" class="rounded-lg px-3 py-1.5 text-xs font-semibold transition">Gastos</button>
                    <button type="button" @click="seriesMode = 'net'" :class="seriesMode === 'net' ? 'bg-white text-teal-700 shadow-2xs' : 'text-slate-600'" class="rounded-lg px-3 py-1.5 text-xs font-semibold transition">Ahorro (+ / -)</button>
                </div>
            </div>

            {{-- Gráfico de barras agrupadas (Ingresos / Gastos) --}}
            <div x-show="seriesMode !== 'net'" class="overflow-x-auto">
                <div class="min-w-[520px]">
                    <div class="grid h-56 items-end gap-2 border-b border-slate-200 pb-2" style="grid-template-columns: repeat({{ count($monthlySeries) }}, minmax(0, 1fr));">
                        @foreach ($monthlySeries as $idx => $point)
                            @php
                                $incHeight = $maxBarValue > 0 ? max($point['income'] > 0 ? 6 : 0, (int) round(($point['income'] / $maxBarValue) * 100)) : 0;
                                $expHeight = $maxBarValue > 0 ? max($point['expense'] > 0 ? 6 : 0, (int) round(($point['expense'] / $maxBarValue) * 100)) : 0;
                            @endphp
                            <button
                                type="button"
                                @mouseenter="selectedMonthIdx = {{ $idx }}"
                                @click="selectedMonthIdx = {{ $idx }}"
                                :class="selectedMonthIdx === {{ $idx }} ? 'bg-slate-50 ring-1 ring-slate-200' : 'hover:bg-slate-50/70'"
                                class="flex h-full flex-col items-center justify-end gap-1.5 rounded-xl px-1.5 pt-2 pb-1 transition"
                            >
                                <div class="flex h-full w-full items-end justify-center gap-1.5">
                                    <div
                                        x-show="seriesMode === 'all' || seriesMode === 'income'"
                                        class="w-full max-w-[24px] rounded-t-md bg-emerald-500 transition-all duration-300"
                                        style="height: {{ $incHeight }}%;"
                                        title="Ingresos: {{ $point['income_formatted'] }}"
                                    ></div>
                                    <div
                                        x-show="seriesMode === 'all' || seriesMode === 'expense'"
                                        class="w-full max-w-[24px] rounded-t-md bg-rose-500 transition-all duration-300"
                                        style="height: {{ $expHeight }}%;"
                                        title="Gastos: {{ $point['expense_formatted'] }}"
                                    ></div>
                                </div>
                            </button>
                        @endforeach
                    </div>
                    <div class="mt-2 grid gap-2 text-center" style="grid-template-columns: repeat({{ count($monthlySeries) }}, minmax(0, 1fr));">
                        @foreach ($monthlySeries as $idx => $point)
                            <button
                                type="button"
                                @click="selectedMonthIdx = {{ $idx }}"
                                :class="selectedMonthIdx === {{ $idx }} ? 'font-bold text-slate-900' : 'text-slate-500'"
                                class="text-xs transition"
                            >
                                {{ $point['short_label'] }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Gráfico divergente Positivo vs Negativo (Ahorro neto mensual) --}}
            <div x-show="seriesMode === 'net'" x-cloak class="overflow-x-auto">
                <div class="min-w-[520px]">
                    <div class="grid h-56 items-center gap-2" style="grid-template-columns: repeat({{ count($monthlySeries) }}, minmax(0, 1fr));">
                        @foreach ($monthlySeries as $idx => $point)
                            @php
                                $pct = $maxAbsNet > 0 ? max($point['net'] != 0 ? 8 : 0, (int) round((abs($point['net']) / $maxAbsNet) * 100)) : 0;
                                $isPos = $point['net'] >= 0;
                            @endphp
                            <button
                                type="button"
                                @mouseenter="selectedMonthIdx = {{ $idx }}"
                                @click="selectedMonthIdx = {{ $idx }}"
                                :class="selectedMonthIdx === {{ $idx }} ? 'bg-slate-50 ring-1 ring-slate-200' : 'hover:bg-slate-50/70'"
                                class="flex h-full flex-col justify-center rounded-xl px-1.5 py-2 transition"
                            >
                                <div class="flex h-1/2 w-full items-end justify-center border-b border-slate-300 pb-0.5">
                                    @if ($isPos && $pct > 0)
                                        <div class="w-full max-w-[28px] rounded-t-md bg-emerald-500" style="height: {{ $pct }}%;"></div>
                                    @endif
                                </div>
                                <div class="flex h-1/2 w-full items-start justify-center pt-0.5">
                                    @if (! $isPos && $pct > 0)
                                        <div class="w-full max-w-[28px] rounded-b-md bg-rose-500" style="height: {{ $pct }}%;"></div>
                                    @endif
                                </div>
                            </button>
                        @endforeach
                    </div>
                    <div class="mt-2 grid gap-2 text-center" style="grid-template-columns: repeat({{ count($monthlySeries) }}, minmax(0, 1fr));">
                        @foreach ($monthlySeries as $idx => $point)
                            <button
                                type="button"
                                @click="selectedMonthIdx = {{ $idx }}"
                                :class="selectedMonthIdx === {{ $idx }} ? 'font-bold text-slate-900' : 'text-slate-500'"
                                class="text-xs transition"
                            >
                                {{ $point['short_label'] }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Barra interactiva con detalle del mes seleccionado --}}
            <div x-show="activeMonth" class="mt-5 grid gap-3 rounded-xl border border-slate-200 bg-slate-50/80 p-4 sm:grid-cols-4">
                <div>
                    <p class="text-[11px] font-semibold uppercase text-slate-500">Mes seleccionado</p>
                    <p class="mt-0.5 text-sm font-bold text-slate-900" x-text="activeMonth?.label"></p>
                    <span
                        class="mt-1 inline-block rounded-full px-2 py-0.5 text-[11px] font-semibold"
                        :class="activeMonth?.status === 'positive' ? 'bg-emerald-100 text-emerald-700' : (activeMonth?.status === 'negative' ? 'bg-rose-100 text-rose-700' : 'bg-slate-200 text-slate-600')"
                        x-text="activeMonth?.status === 'positive' ? 'Mes positivo' : (activeMonth?.status === 'negative' ? 'Mes negativo' : 'Sin variación')"
                    ></span>
                </div>
                <div>
                    <p class="text-[11px] font-semibold uppercase text-slate-500">Ingresos</p>
                    <p class="mt-0.5 text-sm font-bold text-emerald-600" x-text="'+' + (activeMonth?.income_formatted || '$ 0')"></p>
                </div>
                <div>
                    <p class="text-[11px] font-semibold uppercase text-slate-500">Gastos</p>
                    <p class="mt-0.5 text-sm font-bold text-rose-600" x-text="'-' + (activeMonth?.expense_formatted || '$ 0')"></p>
                </div>
                <div>
                    <p class="text-[11px] font-semibold uppercase text-slate-500">Balance / Ahorro</p>
                    <p
                        class="mt-0.5 text-sm font-bold"
                        :class="(activeMonth?.net || 0) >= 0 ? 'text-teal-700' : 'text-rose-600'"
                        x-text="(activeMonth?.net_formatted || '$ 0') + ' (' + (activeMonth?.savings_rate || 0) + '%)'"
                    ></p>
                </div>
            </div>
        </section>

        {{-- 4. DISTRIBUCIÓN POR CATEGORÍA + RECOMENDACIONES --}}
        <div class="grid gap-6 lg:grid-cols-5">
            {{-- Gráfico de Dona por Categoría --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs lg:col-span-3">
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Distribución por categoría</h2>
                        <p class="text-xs text-slate-500">Identifica en qué se concentra tu dinero.</p>
                    </div>
                    <div class="inline-flex rounded-xl bg-slate-100 p-1">
                        <button type="button" @click="donutMode = 'expense'" :class="donutMode === 'expense' ? 'bg-white text-rose-700 shadow-2xs' : 'text-slate-600'" class="rounded-lg px-3 py-1.5 text-xs font-semibold transition">Gastos</button>
                        <button type="button" @click="donutMode = 'income'" :class="donutMode === 'income' ? 'bg-white text-emerald-700 shadow-2xs' : 'text-slate-600'" class="rounded-lg px-3 py-1.5 text-xs font-semibold transition">Ingresos</button>
                    </div>
                </div>

                {{-- Vista Gastos --}}
                <div x-show="donutMode === 'expense'">
                    @if (count($expenseByCategory) === 0)
                        <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 p-8 text-center text-xs text-slate-500">
                            No hay gastos registrados en los últimos {{ $months }} meses.
                        </div>
                    @else
                        <div class="grid items-center gap-6 sm:grid-cols-5">
                            <div class="flex justify-center sm:col-span-2">
                                <div class="relative flex h-44 w-44 items-center justify-center">
                                    <svg class="h-44 w-44 -rotate-90" viewBox="0 0 100 100">
                                        <circle cx="50" cy="50" r="40" fill="none" stroke="currentColor" stroke-width="14" class="text-slate-100" />
                                        @foreach ($expenseDonut as $seg)
                                            <circle
                                                cx="50" cy="50" r="40"
                                                fill="none"
                                                stroke="{{ $seg['color'] }}"
                                                stroke-width="14"
                                                stroke-dasharray="{{ $seg['dash'] }}"
                                                stroke-dashoffset="{{ $seg['offset'] }}"
                                            >
                                                <title>{{ $seg['name'] }}: {{ $seg['percentage'] }}%</title>
                                            </circle>
                                        @endforeach
                                    </svg>
                                    <div class="absolute text-center">
                                        <p class="text-[10px] font-semibold uppercase text-slate-500">Total gastos</p>
                                        <p class="text-sm font-extrabold text-slate-900">{{ \App\Support\Money::format($summary['total_expense'], $defaultCurrency) }}</p>
                                    </div>
                                </div>
                            </div>
                            <ul class="space-y-3 sm:col-span-3">
                                @foreach (array_slice($expenseByCategory, 0, 6) as $cat)
                                    <li>
                                        <div class="flex items-center justify-between gap-2 text-xs">
                                            <div class="flex min-w-0 items-center gap-2">
                                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg" style="background-color: {{ $cat['color'] }}1a; color: {{ $cat['color'] }};">
                                                    <x-category-icon :name="$cat['icon']" class="h-3.5 w-3.5" />
                                                </span>
                                                <span class="truncate font-semibold text-slate-800">{{ $cat['name'] }}</span>
                                            </div>
                                            <span class="shrink-0 font-bold text-slate-900">
                                                {{ \App\Support\Money::format($cat['formatted'], $defaultCurrency) }}
                                                <span class="font-normal text-slate-500">({{ $cat['percentage'] }}%)</span>
                                            </span>
                                        </div>
                                        <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                                            <div class="h-full rounded-full" style="width: {{ min(100, $cat['percentage']) }}%; background-color: {{ $cat['color'] }};"></div>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>

                {{-- Vista Ingresos --}}
                <div x-show="donutMode === 'income'" x-cloak>
                    @if (count($incomeByCategory) === 0)
                        <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/60 p-8 text-center text-xs text-slate-500">
                            No hay ingresos registrados en los últimos {{ $months }} meses.
                        </div>
                    @else
                        <div class="grid items-center gap-6 sm:grid-cols-5">
                            <div class="flex justify-center sm:col-span-2">
                                <div class="relative flex h-44 w-44 items-center justify-center">
                                    <svg class="h-44 w-44 -rotate-90" viewBox="0 0 100 100">
                                        <circle cx="50" cy="50" r="40" fill="none" stroke="currentColor" stroke-width="14" class="text-slate-100" />
                                        @foreach ($incomeDonut as $seg)
                                            <circle
                                                cx="50" cy="50" r="40"
                                                fill="none"
                                                stroke="{{ $seg['color'] }}"
                                                stroke-width="14"
                                                stroke-dasharray="{{ $seg['dash'] }}"
                                                stroke-dashoffset="{{ $seg['offset'] }}"
                                            >
                                                <title>{{ $seg['name'] }}: {{ $seg['percentage'] }}%</title>
                                            </circle>
                                        @endforeach
                                    </svg>
                                    <div class="absolute text-center">
                                        <p class="text-[10px] font-semibold uppercase text-slate-500">Total ingresos</p>
                                        <p class="text-sm font-extrabold text-slate-900">{{ \App\Support\Money::format($summary['total_income'], $defaultCurrency) }}</p>
                                    </div>
                                </div>
                            </div>
                            <ul class="space-y-3 sm:col-span-3">
                                @foreach (array_slice($incomeByCategory, 0, 6) as $cat)
                                    <li>
                                        <div class="flex items-center justify-between gap-2 text-xs">
                                            <div class="flex min-w-0 items-center gap-2">
                                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg" style="background-color: {{ $cat['color'] }}1a; color: {{ $cat['color'] }};">
                                                    <x-category-icon :name="$cat['icon']" class="h-3.5 w-3.5" />
                                                </span>
                                                <span class="truncate font-semibold text-slate-800">{{ $cat['name'] }}</span>
                                            </div>
                                            <span class="shrink-0 font-bold text-slate-900">
                                                {{ \App\Support\Money::format($cat['formatted'], $defaultCurrency) }}
                                                <span class="font-normal text-slate-500">({{ $cat['percentage'] }}%)</span>
                                            </span>
                                        </div>
                                        <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                                            <div class="h-full rounded-full" style="width: {{ min(100, $cat['percentage']) }}%; background-color: {{ $cat['color'] }};"></div>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </section>

            {{-- Panel de Recomendaciones Personalizadas --}}
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs lg:col-span-2">
                <div class="mb-4">
                    <h2 class="text-base font-bold text-slate-900">Recomendaciones para ti</h2>
                    <p class="text-xs text-slate-500">Consejos automáticos basados en tus movimientos reales.</p>
                </div>

                <div class="space-y-3">
                    @foreach ($recommendations as $rec)
                        @php
                            $style = [
                                'success' => 'border-emerald-200 bg-emerald-50/60 text-emerald-900',
                                'warning' => 'border-amber-200 bg-amber-50/60 text-amber-900',
                                'danger'  => 'border-rose-200 bg-rose-50/60 text-rose-900',
                                'info'    => 'border-slate-200 bg-slate-50/70 text-slate-900',
                            ][$rec['level']] ?? 'border-slate-200 bg-slate-50/70 text-slate-900';
                        @endphp
                        <div class="rounded-xl border p-3.5 {{ $style }}">
                            <p class="text-xs font-bold">{{ $rec['title'] }}</p>
                            <p class="mt-1 text-xs leading-relaxed opacity-85">{{ $rec['body'] }}</p>
                            @if (Route::has($rec['action_route']))
                                <a href="{{ route($rec['action_route']) }}" class="mt-2 inline-flex items-center gap-1 text-xs font-bold text-teal-700 hover:underline">
                                    {{ $rec['action_label'] }} →
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        </div>
    </div>
@endsection
