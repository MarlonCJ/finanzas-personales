@php
    $isEdit = isset($category);
    $selectedType = old('type', $isEdit ? $category->type->value : \App\Enums\CategoryType::Expense->value);
    $selectedParent = (string) old('parent_id', $isEdit ? ($category->parent_id ?? '') : '');
    $parentsPayload = $parentCategories->map(fn ($p) => [
        'id' => (string) $p->id,
        'name' => $p->name,
        'type' => $p->type->value,
    ])->values();
@endphp

<div
    x-data='{
        type: @json($selectedType),
        parentId: @json($selectedParent),
        parents: @json($parentsPayload),
        get filteredParents() {
            return this.parents.filter(p => p.type === this.type);
        },
        onTypeChange() {
            if (!this.filteredParents.some(p => p.id === this.parentId)) {
                this.parentId = "";
            }
        }
    }'
    class="space-y-5"
>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="name" class="block text-sm font-medium text-slate-700">Nombre</label>
            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name', $isEdit ? $category->name : '') }}"
                required
                placeholder="Ej. Mercado, Gimnasio, Bonos"
                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 focus:outline-none"
            >
            @error('name')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="type" class="block text-sm font-medium text-slate-700">Tipo</label>
            <select
                id="type"
                name="type"
                x-model="type"
                @change="onTypeChange()"
                required
                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 focus:outline-none"
            >
                @foreach ($categoryTypes as $categoryType)
                    <option value="{{ $categoryType->value }}" @selected($selectedType === $categoryType->value)>
                        {{ $categoryType->label() }}
                    </option>
                @endforeach
            </select>
            @error('type')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="parent_id" class="block text-sm font-medium text-slate-700">Categoría padre (opcional)</label>
            <select
                id="parent_id"
                name="parent_id"
                x-model="parentId"
                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-teal-600 focus:ring-2 focus:ring-teal-600/20 focus:outline-none"
            >
                <option value="">Ninguna (categoría principal)</option>
                <template x-for="parent in filteredParents" :key="parent.id">
                    <option :value="parent.id" x-text="parent.name" :selected="parent.id === parentId"></option>
                </template>
            </select>
            @error('parent_id')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="color" class="block text-sm font-medium text-slate-700">Color</label>
            <input
                id="color"
                name="color"
                type="color"
                value="{{ old('color', $isEdit ? $category->color : '#0f766e') }}"
                class="mt-1.5 block h-10 w-full cursor-pointer rounded-xl border border-slate-300 bg-white p-1"
            >
            @error('color')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="flex items-center gap-2">
        <input type="hidden" name="is_active" value="0">
        <input
            id="is_active"
            name="is_active"
            type="checkbox"
            value="1"
            @checked((bool) old('is_active', $isEdit ? $category->is_active : true))
            class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-600"
        >
        <label for="is_active" class="text-sm text-slate-700">Categoría activa</label>
    </div>

    <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4">
        <a
            href="{{ route('categories.index') }}"
            class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50"
        >
            Cancelar
        </a>
        <button
            type="submit"
            class="rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-teal-800"
        >
            {{ $isEdit ? 'Guardar cambios' : 'Crear categoría' }}
        </button>
    </div>
</div>
