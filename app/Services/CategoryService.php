<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CategoryType;
use App\Models\Category;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class CategoryService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Category
    {
        return DB::transaction(function () use ($user, $data): Category {
            $type = $data['type'] instanceof CategoryType
                ? $data['type']
                : CategoryType::from((string) $data['type']);

            $parentId = isset($data['parent_id']) && $data['parent_id'] !== ''
                ? (int) $data['parent_id']
                : null;

            if ($parentId !== null) {
                $parent = Category::query()
                    ->whereKey($parentId)
                    ->where('user_id', $user->id)
                    ->first();

                if ($parent === null) {
                    throw new DomainException('La categoría padre seleccionada no es válida.');
                }

                if ($parent->type !== $type) {
                    throw new DomainException('La categoría padre debe tener el mismo tipo (ingreso o gasto).');
                }

                if ($parent->parent_id !== null) {
                    throw new DomainException('No se permiten más de dos niveles de subcategorías.');
                }
            }

            return Category::create([
                'user_id' => $user->id,
                'parent_id' => $parentId,
                'name' => trim((string) $data['name']),
                'type' => $type,
                'color' => (string) ($data['color'] ?? '#64748b'),
                'icon' => (string) ($data['icon'] ?? 'tag'),
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Category $category, array $data): Category
    {
        return DB::transaction(function () use ($category, $data): Category {
            /** @var Category $locked */
            $locked = Category::query()
                ->whereKey($category->id)
                ->lockForUpdate()
                ->firstOrFail();

            $newType = array_key_exists('type', $data)
                ? ($data['type'] instanceof CategoryType ? $data['type'] : CategoryType::from((string) $data['type']))
                : $locked->type;

            if ($newType !== $locked->type) {
                if ($locked->transactions()->exists() || $locked->children()->exists()) {
                    throw new DomainException(
                        'No puedes cambiar el tipo de una categoría que ya tiene movimientos o subcategorías.'
                    );
                }
            }

            $parentId = array_key_exists('parent_id', $data)
                ? ($data['parent_id'] !== null && $data['parent_id'] !== '' ? (int) $data['parent_id'] : null)
                : $locked->parent_id;

            if ($parentId !== null) {
                if ($parentId === $locked->id) {
                    throw new DomainException('Una categoría no puede ser su propia categoría padre.');
                }

                if ($locked->children()->exists()) {
                    throw new DomainException('Una categoría que tiene subcategorías no puede convertirse en subcategoría.');
                }

                $parent = Category::query()
                    ->whereKey($parentId)
                    ->where('user_id', $locked->user_id)
                    ->first();

                if ($parent === null || $parent->type !== $newType || $parent->parent_id !== null) {
                    throw new DomainException('La categoría padre seleccionada no es válida.');
                }
            }

            $locked->update([
                'parent_id' => $parentId,
                'name' => trim((string) ($data['name'] ?? $locked->name)),
                'type' => $newType,
                'color' => (string) ($data['color'] ?? $locked->color),
                'icon' => (string) ($data['icon'] ?? $locked->icon),
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $locked->is_active,
            ]);

            return $locked->refresh();
        });
    }

    public function delete(Category $category): void
    {
        DB::transaction(function () use ($category): void {
            /** @var Category $locked */
            $locked = Category::query()
                ->whereKey($category->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->transactions()->exists()) {
                throw new DomainException(
                    'No puedes eliminar una categoría con movimientos registrados. Puedes desactivarla en su lugar.'
                );
            }

            if ($locked->children()->exists()) {
                throw new DomainException(
                    'No puedes eliminar una categoría que tiene subcategorías asociadas.'
                );
            }

            $locked->delete();
        });
    }
}
