<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CategoryType;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_crud_categories_and_subcategories(): void
    {
        $user = User::factory()->create();

        // Categoría padre
        $this->actingAs($user)
            ->post(route('categories.store'), [
                'name' => 'Mascotas',
                'type' => CategoryType::Expense->value,
                'color' => '#ea580c',
                'is_active' => '1',
            ])
            ->assertRedirect(route('categories.index'));

        $parent = Category::query()->where('user_id', $user->id)->where('name', 'Mascotas')->firstOrFail();

        // Subcategoría
        $this->actingAs($user)
            ->post(route('categories.store'), [
                'name' => 'Veterinaria',
                'type' => CategoryType::Expense->value,
                'parent_id' => $parent->id,
                'color' => '#ea580c',
                'is_active' => '1',
            ])
            ->assertRedirect(route('categories.index'));

        $child = Category::query()->where('user_id', $user->id)->where('name', 'Veterinaria')->firstOrFail();
        $this->assertSame($parent->id, $child->parent_id);

        // No puede eliminar padre mientras tenga hijos
        $this->actingAs($user)
            ->delete(route('categories.destroy', $parent))
            ->assertRedirect(route('categories.index'))
            ->assertSessionHas('error');

        // Eliminar hijo y luego padre
        $this->actingAs($user)->delete(route('categories.destroy', $child))->assertRedirect(route('categories.index'));
        $this->actingAs($user)->delete(route('categories.destroy', $parent))->assertRedirect(route('categories.index'));

        $this->assertDatabaseMissing('categories', ['id' => $parent->id]);
    }

    public function test_user_cannot_use_another_users_category_as_parent_or_modify_it(): void
    {
        $owner = User::factory()->create();
        $attacker = User::factory()->create();
        $ownerCategory = Category::factory()->for($owner)->expense()->create(['name' => 'Privada']);

        // Intento IDOR al asignar parent_id ajeno
        $this->actingAs($attacker)
            ->post(route('categories.store'), [
                'name' => 'Subcategoría ajena',
                'type' => CategoryType::Expense->value,
                'parent_id' => $ownerCategory->id,
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('parent_id');

        // Intento IDOR de edición/eliminación
        $this->actingAs($attacker)->get(route('categories.edit', $ownerCategory))->assertForbidden();
        $this->actingAs($attacker)->delete(route('categories.destroy', $ownerCategory))->assertForbidden();
    }
}
