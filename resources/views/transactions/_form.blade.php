@php
    $isEdit = isset($transaction);
    $selectedType = old('type', $isEdit ? $transaction->type->value : \App\Enums\TransactionType::Expense->value);
    $selectedAccountId = (string) old('account_id', $isEdit ? $transaction->account_id : ($accounts->first()?->id ?? ''));
    $selectedDestinationId = (string) old('destination_account_id', $isEdit ? ($transaction->destination_account_id ?? '') : '');
    $selectedCategoryId = (string) old('category_id', $isEdit ? ($transaction->category_id ?? '') : '');

    $accountsPayload = $accounts->map(fn ($a) => [
        'id' => (string) $a->id,
        'name' => $a->name,
        'balance' => \App\Support\Money::format((string) $a->current_balance, $a->currency),
    ])->values();

    $categoriesPayload = $categories->map(fn ($c) => [
        'id' => (string) $c->id,
        'name' => $c->full_name,
        'type' => $c->type->value,
    ])->values();
@endphp

@if ($accounts->isEmpty())
    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
        Necesitas crear al menos una cuenta activa antes de registrar movimientos.
        <a href="{{ route('accounts.create') }}" class="font-semibold underline">Crear cuenta ahora</a>.
    </div>
@else
    <div
        x-data='{
            type: @json($selectedType),
            accountId: @json($selectedAccountId),
            destinationAccountId: @json($selectedDestinationId),
            categoryId: @json($selectedCategoryId),
            accounts: @json($accountsPayload),
            categories: @json($categoriesPayload),
            get filteredCategories() {
                return this.categories.filter(c => c.type === this.type);
            },
            get destinationAccounts() {
                return this.accounts.filter(a => a.id !== this.accountId);
            },
            setType(newType) {
                this.type = newType;
                if (newType === "transfer") {
                    this.categoryId = "";
                    if (this.destinationAccountId === this.accountId) {
                        this.destinationAccountId = "";
                    }
                } else {
                    this.destinationAccountId = "";
                    if (!this.filteredCategories.some(c => c.id === this.categoryId)) {
                        this.categoryId = "";
                    }
                }
            },
            onAccountChange() {
                if (this.destinationAccountId === this.accountId) {
                    this.destinationAccountId = "";
                }
            }
        }'
        class="space-y-5"
    >
        {{-- Selector visual de tipo de movimiento --}}
        <div>
            <span class="block text-sm font-medium text-slate-700">Tipo de movimiento</span>
            <input type="hidden" name="type" :value="type">
            <div class="mt-2 grid grid-cols-3 gap-2">
                <button
                    type="button"
                    @click="setType('expense')"
                    :class="type === 'expense' ? 'border-rose-600 bg-rose-50 text-rose-700 ring-1 ring-rose-600' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                    class="rounded-xl border px-3 py-2.5 text-sm font-semibold transition"
                >
                    Gasto
                </button>
                <button
                    type="button"
                    @click="setType('income')"
                    :class="type === 'income' ? 'border-emerald-600 bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                    class="rounded-xl border px-3 py-2.5 text-sm font-semibold transition"
                >
                    Ingreso
                </button>
                <button
                    type="button"
                    @click="setType('transfer')"
                    :class="type === 'transfer' ? 'border-indigo-600 bg-indigo-50 text-indigo-700 ring-1 ring-indigo-600' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
                    class="rounded-xl border px-3 py-2.5 text-sm font-semibold transition"
                >
                    Transferencia
                </button>
            </div>
            @error('type')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="amount" class="block text-sm font-medium text-slate-700">Monto</label>
                <input
                    id="amount"
                    name="amount"
                    type="number"
                    step="0.01"
                    min="0.01"
                    value="{{ old('amount', $isEdit ? $transaction->amount : '') }}"
                    required
                    placeholder="0.00"
                    class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-900 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 focus:outline-none"
                >
                @error('amount')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="transaction_date" class="block text-sm font-medium text-slate-700">Fecha</label>
                <input
                    id="transaction_date"
                    name="transaction_date"
                    type="date"
                    value="{{ old('transaction_date', $isEdit ? $transaction->transaction_date->toDateString() : now()->toDateString()) }}"
                    required
                    class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 focus:outline-none"
                >
                @error('transaction_date')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="account_id" class="block text-sm font-medium text-slate-700" x-text="type === 'transfer' ? 'Cuenta origen' : 'Cuenta'"></label>
                <select
                    id="account_id"
                    name="account_id"
                    x-model="accountId"
                    @change="onAccountChange()"
                    required
                    class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 focus:outline-none"
                >
                    <option value="">Selecciona una cuenta</option>
                    <template x-for="acc in accounts" :key="acc.id">
                        <option :value="acc.id" x-text="acc.name + ' (' + acc.balance + ')'" :selected="acc.id === accountId"></option>
                    </template>
                </select>
                @error('account_id')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Cuenta destino (solo transferencias) --}}
            <div x-show="type === 'transfer'" x-cloak>
                <label for="destination_account_id" class="block text-sm font-medium text-slate-700">Cuenta destino</label>
                <select
                    id="destination_account_id"
                    name="destination_account_id"
                    x-model="destinationAccountId"
                    :disabled="type !== 'transfer'"
                    :required="type === 'transfer'"
                    class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 focus:outline-none"
                >
                    <option value="">Selecciona cuenta destino</option>
                    <template x-for="acc in destinationAccounts" :key="acc.id">
                        <option :value="acc.id" x-text="acc.name + ' (' + acc.balance + ')'" :selected="acc.id === destinationAccountId"></option>
                    </template>
                </select>
                @error('destination_account_id')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Categoría (solo ingresos y gastos) --}}
            <div x-show="type !== 'transfer'">
                <label for="category_id" class="block text-sm font-medium text-slate-700">Categoría</label>
                <select
                    id="category_id"
                    name="category_id"
                    x-model="categoryId"
                    :disabled="type === 'transfer'"
                    :required="type !== 'transfer'"
                    class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 focus:outline-none"
                >
                    <option value="">Selecciona una categoría</option>
                    <template x-for="cat in filteredCategories" :key="cat.id">
                        <option :value="cat.id" x-text="cat.name" :selected="cat.id === categoryId"></option>
                    </template>
                </select>
                @error('category_id')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <label for="description" class="block text-sm font-medium text-slate-700">Descripción</label>
            <input
                id="description"
                name="description"
                type="text"
                value="{{ old('description', $isEdit ? $transaction->description : '') }}"
                required
                placeholder="Ej. Mercado semanal, Pago salario, Retiro cajero"
                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 focus:outline-none"
            >
            @error('description')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="reference" class="block text-sm font-medium text-slate-700">Referencia (opcional)</label>
                <input
                    id="reference"
                    name="reference"
                    type="text"
                    value="{{ old('reference', $isEdit ? $transaction->reference : '') }}"
                    placeholder="Ej. Factura #1045, Comprobante PSE"
                    class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 focus:outline-none"
                >
                @error('reference')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="notes" class="block text-sm font-medium text-slate-700">Notas (opcional)</label>
                <input
                    id="notes"
                    name="notes"
                    type="text"
                    value="{{ old('notes', $isEdit ? $transaction->notes : '') }}"
                    placeholder="Detalle adicional..."
                    class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 focus:outline-none"
                >
                @error('notes')
                    <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Comprobante privado (opcional) --}}
        <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
            <label for="attachment" class="block text-sm font-medium text-slate-700">Comprobante o factura (opcional)</label>
            <input
                id="attachment"
                name="attachment"
                type="file"
                accept=".jpg,.jpeg,.png,.webp,.pdf"
                class="mt-1.5 block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-teal-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-teal-700 hover:file:bg-teal-100"
            >
            <p class="mt-1 text-xs text-slate-500">Se guarda en disco privado (JPG, PNG, WEBP o PDF · máx. 5 MB).</p>
            @error('attachment')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror

            @if ($isEdit && $transaction->attachment_path)
                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs">
                    <a
                        href="{{ route('transactions.attachment', $transaction) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="font-semibold text-teal-700 hover:underline"
                    >
                        Ver comprobante adjunto actual
                    </a>
                    <label class="inline-flex items-center gap-1.5 text-rose-700">
                        <input type="checkbox" name="remove_attachment" value="1" class="h-3.5 w-3.5 rounded border-slate-300 text-rose-600">
                        <span>Eliminar comprobante actual</span>
                    </label>
                </div>
            @endif
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4">
            <a
                href="{{ route('transactions.index') }}"
                class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50"
            >
                Cancelar
            </a>
            <button
                type="submit"
                class="rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-teal-800"
            >
                {{ $isEdit ? 'Guardar cambios' : 'Registrar movimiento' }}
            </button>
        </div>
    </div>
@endif
