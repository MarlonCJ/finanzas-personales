@php
    $isEdit = isset($recurring);
    $selectedType = old('type', $isEdit ? $recurring->type->value : \App\Enums\TransactionType::Expense->value);
    $selectedAccountId = (string) old('account_id', $isEdit ? $recurring->account_id : ($accounts->first()?->id ?? ''));
    $selectedDestinationId = (string) old('destination_account_id', $isEdit ? ($recurring->destination_account_id ?? '') : '');
    $selectedCategoryId = (string) old('category_id', $isEdit ? ($recurring->category_id ?? '') : '');
    $selectedFrequency = old('frequency', $isEdit ? $recurring->frequency->value : \App\Enums\RecurrenceFrequency::Monthly->value);

    $accountsPayload = $accounts->map(fn ($a) => [
        'id' => (string) $a->id,
        'name' => $a->name,
    ])->values();

    $categoriesPayload = $categories->map(fn ($c) => [
        'id' => (string) $c->id,
        'name' => $c->full_name,
        'type' => $c->type->value,
    ])->values();
@endphp

@if ($accounts->isEmpty())
    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
        Necesitas crear al menos una cuenta activa antes de programar movimientos recurrentes.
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
                    if (this.destinationAccountId === this.accountId) this.destinationAccountId = "";
                } else {
                    this.destinationAccountId = "";
                    if (!this.filteredCategories.some(c => c.id === this.categoryId)) this.categoryId = "";
                }
            }
        }'
        class="space-y-5"
    >
        <div>
            <span class="block text-sm font-medium text-slate-700">Tipo de movimiento</span>
            <input type="hidden" name="type" :value="type">
            <div class="mt-2 grid grid-cols-3 gap-2">
                <button type="button" @click="setType('expense')" :class="type === 'expense' ? 'border-rose-600 bg-rose-50 text-rose-700 ring-1 ring-rose-600' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'" class="rounded-xl border px-3 py-2.5 text-sm font-semibold transition">Gasto</button>
                <button type="button" @click="setType('income')" :class="type === 'income' ? 'border-emerald-600 bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'" class="rounded-xl border px-3 py-2.5 text-sm font-semibold transition">Ingreso</button>
                <button type="button" @click="setType('transfer')" :class="type === 'transfer' ? 'border-indigo-600 bg-indigo-50 text-indigo-700 ring-1 ring-indigo-600' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'" class="rounded-xl border px-3 py-2.5 text-sm font-semibold transition">Transferencia</button>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="description" class="block text-sm font-medium text-slate-700">Descripción</label>
                <input
                    id="description"
                    name="description"
                    type="text"
                    value="{{ old('description', $isEdit ? $recurring->description : '') }}"
                    required
                    placeholder="Ej. Arriendo, Internet, Netflix, Salario"
                    class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                >
                @error('description') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="amount" class="block text-sm font-medium text-slate-700">Monto</label>
                <input
                    id="amount"
                    name="amount"
                    type="number"
                    step="0.01"
                    min="0.01"
                    value="{{ old('amount', $isEdit ? $recurring->amount : '') }}"
                    required
                    class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-900 focus:border-teal-600 focus:outline-none"
                >
                @error('amount') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="account_id" class="block text-sm font-medium text-slate-700" x-text="type === 'transfer' ? 'Cuenta origen' : 'Cuenta'"></label>
                <select id="account_id" name="account_id" x-model="accountId" required class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none">
                    <option value="">Selecciona una cuenta</option>
                    <template x-for="acc in accounts" :key="acc.id">
                        <option :value="acc.id" x-text="acc.name" :selected="acc.id === accountId"></option>
                    </template>
                </select>
                @error('account_id') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div x-show="type === 'transfer'" x-cloak>
                <label for="destination_account_id" class="block text-sm font-medium text-slate-700">Cuenta destino</label>
                <select id="destination_account_id" name="destination_account_id" x-model="destinationAccountId" :disabled="type !== 'transfer'" :required="type === 'transfer'" class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none">
                    <option value="">Selecciona cuenta destino</option>
                    <template x-for="acc in destinationAccounts" :key="acc.id">
                        <option :value="acc.id" x-text="acc.name" :selected="acc.id === destinationAccountId"></option>
                    </template>
                </select>
                @error('destination_account_id') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div x-show="type !== 'transfer'">
                <label for="category_id" class="block text-sm font-medium text-slate-700">Categoría</label>
                <select id="category_id" name="category_id" x-model="categoryId" :disabled="type === 'transfer'" :required="type !== 'transfer'" class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none">
                    <option value="">Selecciona una categoría</option>
                    <template x-for="cat in filteredCategories" :key="cat.id">
                        <option :value="cat.id" x-text="cat.name" :selected="cat.id === categoryId"></option>
                    </template>
                </select>
                @error('category_id') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label for="frequency" class="block text-sm font-medium text-slate-700">Frecuencia</label>
                <select id="frequency" name="frequency" required class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none">
                    @foreach ($frequencies as $freq)
                        <option value="{{ $freq->value }}" @selected($selectedFrequency === $freq->value)>{{ $freq->label() }}</option>
                    @endforeach
                </select>
                @error('frequency') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="start_date" class="block text-sm font-medium text-slate-700">Fecha de inicio</label>
                <input
                    id="start_date"
                    name="start_date"
                    type="date"
                    value="{{ old('start_date', $isEdit ? $recurring->start_date->toDateString() : now()->toDateString()) }}"
                    required
                    class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                >
                @error('start_date') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="end_date" class="block text-sm font-medium text-slate-700">Fecha fin (opcional)</label>
                <input
                    id="end_date"
                    name="end_date"
                    type="date"
                    value="{{ old('end_date', $isEdit ? $recurring->end_date?->toDateString() : '') }}"
                    class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none"
                >
                @error('end_date') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
        </div>

        @if ($isEdit)
            <div>
                <label for="next_run_date" class="block text-sm font-medium text-slate-700">Próxima fecha programada</label>
                <input
                    id="next_run_date"
                    name="next_run_date"
                    type="date"
                    value="{{ old('next_run_date', $recurring->next_run_date->toDateString()) }}"
                    required
                    class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:outline-none sm:max-w-xs"
                >
                @error('next_run_date') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>
        @endif

        <div class="space-y-2.5">
            <div class="flex items-center gap-2">
                <input type="hidden" name="auto_create" value="0">
                <input id="auto_create" name="auto_create" type="checkbox" value="1" @checked((bool) old('auto_create', $isEdit ? $recurring->auto_create : true)) class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-600">
                <label for="auto_create" class="text-sm text-slate-700">Registrar automáticamente al llegar la fecha (mediante el programador de tareas)</label>
            </div>

            <div class="flex items-center gap-2">
                <input type="hidden" name="is_active" value="0">
                <input id="is_active" name="is_active" type="checkbox" value="1" @checked((bool) old('is_active', $isEdit ? $recurring->is_active : true)) class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-600">
                <label for="is_active" class="text-sm text-slate-700">Activo</label>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4">
            <a href="{{ route('recurring.index') }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancelar</a>
            <button type="submit" class="rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-teal-800">
                {{ $isEdit ? 'Guardar cambios' : 'Crear recurrente' }}
            </button>
        </div>
    </div>
@endif
