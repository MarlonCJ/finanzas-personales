@php
    $isEdit = isset($category);
    $defaultType = $presetType ?? \App\Enums\CategoryType::Expense->value;
    $selectedType = old('type', $isEdit ? $category->type->value : $defaultType);
    $selectedParent = (string) old('parent_id', $isEdit ? ($category->parent_id ?? '') : ($presetParentId ?? ''));
    $selectedColor = old('color', $isEdit ? ($category->color ?: '#0f766e') : '#0f766e');
    $selectedIcon = old('icon', $isEdit ? ($category->icon ?: 'tag') : 'tag');
    $initialName = old('name', $isEdit ? $category->name : '');

    $parentsPayload = $parentCategories->map(fn ($p) => [
        'id' => (string) $p->id,
        'name' => $p->name,
        'type' => $p->type->value,
    ])->values();

    $icons = \App\Support\CategoryIcons::all();
    $colorPresets = \App\Support\CategoryIcons::colorPresets();
@endphp

<div
    x-data='{
        name: @json($initialName),
        type: @json($selectedType),
        parentId: @json($selectedParent),
        color: @json($selectedColor),
        icon: @json($selectedIcon),
        iconFilter: "",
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
    class="space-y-6"
>
    {{-- Vista previa en tiempo real --}}
    <div class="flex items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-slate-50/70 p-4">
        <div class="flex min-w-0 items-center gap-3.5">
            <span
                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl ring-1 ring-inset ring-black/5 transition"
                :style="'background-color: ' + color + '1a; color: ' + color + ';'"
            >
                @foreach ($icons as $iconKey => $iconMeta)
                    <svg
                        x-show="icon === @js($iconKey)"
                        x-cloak
                        class="h-6 w-6"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.9"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >{!! $iconMeta['paths'] !!}</svg>
                @endforeach
            </span>
            <div class="min-w-0">
                <p class="truncate text-base font-bold text-slate-900" x-text="name.trim() !== '' ? name : 'Vista previa de categoría'"></p>
                <p class="text-xs text-slate-500">
                    <span x-text="type === 'income' ? 'Ingreso' : 'Gasto'"></span>
                    <span x-show="parentId !== ''"> · Subcategoría</span>
                </p>
            </div>
        </div>
        <span
            class="shrink-0 rounded-full px-2.5 py-1 text-xs font-semibold"
            :class="type === 'income' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
            x-text="type === 'income' ? 'Ingreso' : 'Gasto'"
        ></span>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="name" class="block text-sm font-medium text-slate-700">Nombre</label>
            <input
                id="name"
                name="name"
                type="text"
                x-model="name"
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
            <div class="mt-1.5 flex flex-wrap items-center gap-2">
                @foreach ($colorPresets as $preset)
                    <button
                        type="button"
                        @click="color = @js($preset)"
                        title="{{ $preset }}"
                        class="h-7 w-7 rounded-full transition hover:scale-110"
                        :class="color.toLowerCase() === @js($preset) ? 'ring-2 ring-slate-900 ring-offset-2' : 'ring-1 ring-black/10'"
                        style="background-color: {{ $preset }};"
                    ></button>
                @endforeach
                <input
                    id="color"
                    name="color"
                    type="color"
                    x-model="color"
                    title="Elegir color personalizado"
                    class="h-8 w-10 cursor-pointer rounded-lg border border-slate-300 bg-white p-0.5"
                >
            </div>
            @error('color')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- Selector visual de íconos profesionales --}}
    <div>
        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
            <label class="block text-sm font-medium text-slate-700">Ícono de la categoría</label>
            <input
                type="search"
                x-model="iconFilter"
                placeholder="Filtrar ícono (ej. casa, auto, salud)..."
                class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs text-slate-800 placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:outline-none sm:w-56"
            >
        </div>
        <input type="hidden" name="icon" x-model="icon">

        <div class="grid max-h-56 grid-cols-4 gap-2 overflow-y-auto rounded-2xl border border-slate-200 bg-slate-50/50 p-3 sm:grid-cols-6">
            @foreach ($icons as $iconKey => $iconMeta)
                <button
                    type="button"
                    x-show="iconFilter.trim() === '' || @js(mb_strtolower($iconMeta['label'].' '.$iconMeta['group'].' '.$iconKey)).includes(iconFilter.trim().toLowerCase())"
                    @click="icon = @js($iconKey)"
                    title="{{ $iconMeta['label'] }}"
                    :style="icon === @js($iconKey) ? 'border-color: ' + color + '; background-color: ' + color + '18; color: ' + color + ';' : ''"
                    :class="icon === @js($iconKey) ? 'shadow-2xs' : 'border-transparent bg-white text-slate-600 hover:border-slate-300 hover:text-slate-900'"
                    class="flex flex-col items-center justify-center gap-1 rounded-xl border-2 px-2 py-2.5 text-center transition"
                >
                    <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        {!! $iconMeta['paths'] !!}
                    </svg>
                    <span class="w-full truncate text-[10px] font-medium leading-tight">{{ $iconMeta['label'] }}</span>
                </button>
            @endforeach
        </div>
        @error('icon')
            <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
        @enderror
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
