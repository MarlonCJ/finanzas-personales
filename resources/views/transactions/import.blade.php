@extends('layouts.app')

@section('title', 'Importar CSV — '.config('app.name'))
@section('header', 'Importar movimientos desde CSV')
@section('subheader', 'Carga ingresos y gastos masivamente; los saldos de tus cuentas se actualizarán atómicamente.')

@section('actions')
    <a
        href="{{ route('transactions.template') }}"
        class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-2xs hover:bg-slate-50"
    >
        Descargar plantilla CSV
    </a>
@endsection

@section('content')
    <div class="mx-auto max-w-2xl space-y-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
            <h2 class="text-base font-semibold text-slate-900">Formato requerido</h2>
            <p class="mt-1 text-sm text-slate-600">
                El archivo CSV debe incluir el encabezado con las columnas:
                <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-800">fecha,tipo,cuenta,categoria,monto,descripcion,referencia,notas</code>
            </p>
            <ul class="mt-3 list-disc space-y-1 pl-5 text-xs text-slate-600">
                <li><strong>fecha:</strong> formato <code>AAAA-MM-DD</code> (ej. <code>2026-12-14</code>).</li>
                <li><strong>tipo:</strong> <code>ingreso</code> o <code>gasto</code>.</li>
                <li><strong>cuenta</strong> y <strong>categoria:</strong> deben coincidir exactamente con el nombre de tus cuentas y categorías existentes.</li>
                <li><strong>monto:</strong> número positivo con máximo 2 decimales (ej. <code>45000.00</code>).</li>
                <li>Si alguna fila contiene un error, la importación se revierte por completo para proteger tus saldos.</li>
            </ul>
        </div>

        <form method="POST" action="{{ route('transactions.import') }}" enctype="multipart/form-data" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs space-y-5">
            @csrf

            <div>
                <label for="csv_file" class="block text-sm font-medium text-slate-700">Archivo CSV (máx. 2 MB)</label>
                <input
                    id="csv_file"
                    name="csv_file"
                    type="file"
                    accept=".csv,.txt"
                    required
                    class="mt-2 block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-teal-50 file:px-4 file:py-2 text-sm file:font-semibold file:text-teal-700 hover:file:bg-teal-100"
                >
                @error('csv_file')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4">
                <a href="{{ route('transactions.index') }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Cancelar
                </a>
                <button type="submit" class="rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-teal-800">
                    Importar movimientos
                </button>
            </div>
        </form>
    </div>
@endsection
