<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CategoryType;
use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DefaultCategorySeederService
{
    /**
     * Siembra las categorías base en español para un usuario (idempotente).
     */
    public function seedForUser(User $user): void
    {
        DB::transaction(function () use ($user): void {
            foreach ($this->defaultDefinitions() as $definition) {
                $parent = Category::firstOrCreate(
                    [
                        'user_id' => $user->id,
                        'parent_id' => null,
                        'name' => $definition['name'],
                        'type' => $definition['type'],
                    ],
                    [
                        'color' => $definition['color'],
                        'icon' => $definition['icon'],
                        'is_active' => true,
                    ]
                );

                foreach ($definition['children'] ?? [] as $child) {
                    Category::firstOrCreate(
                        [
                            'user_id' => $user->id,
                            'parent_id' => $parent->id,
                            'name' => $child['name'],
                            'type' => $definition['type'],
                        ],
                        [
                            'color' => $child['color'] ?? $definition['color'],
                            'icon' => $child['icon'] ?? $definition['icon'],
                            'is_active' => true,
                        ]
                    );
                }
            }
        });
    }

    /**
     * @return list<array{
     *     name: string,
     *     type: CategoryType,
     *     color: string,
     *     icon: string,
     *     children?: list<array{name: string, color?: string, icon?: string}>
     * }>
     */
    private function defaultDefinitions(): array
    {
        return [
            // Ingresos
            [
                'name' => 'Salario',
                'type' => CategoryType::Income,
                'color' => '#059669',
                'icon' => 'briefcase',
            ],
            [
                'name' => 'Honorarios / Freelance',
                'type' => CategoryType::Income,
                'color' => '#0d9488',
                'icon' => 'laptop',
            ],
            [
                'name' => 'Inversiones y Rendimientos',
                'type' => CategoryType::Income,
                'color' => '#0284c7',
                'icon' => 'trending-up',
            ],
            [
                'name' => 'Otros Ingresos',
                'type' => CategoryType::Income,
                'color' => '#16a34a',
                'icon' => 'plus-circle',
            ],

            // Gastos
            [
                'name' => 'Alimentación',
                'type' => CategoryType::Expense,
                'color' => '#ea580c',
                'icon' => 'utensils',
                'children' => [
                    ['name' => 'Supermercado', 'icon' => 'shopping-cart'],
                    ['name' => 'Restaurantes y Café', 'icon' => 'coffee'],
                ],
            ],
            [
                'name' => 'Vivienda',
                'type' => CategoryType::Expense,
                'color' => '#2563eb',
                'icon' => 'home',
                'children' => [
                    ['name' => 'Arriendo / Hipoteca', 'icon' => 'key'],
                    ['name' => 'Servicios Públicos', 'icon' => 'zap'],
                ],
            ],
            [
                'name' => 'Transporte',
                'type' => CategoryType::Expense,
                'color' => '#7c3aed',
                'icon' => 'car',
                'children' => [
                    ['name' => 'Transporte Público / Apps', 'icon' => 'bus'],
                    ['name' => 'Combustible y Parqueadero', 'icon' => 'fuel'],
                ],
            ],
            [
                'name' => 'Salud y Bienestar',
                'type' => CategoryType::Expense,
                'color' => '#dc2626',
                'icon' => 'heart',
            ],
            [
                'name' => 'Educación',
                'type' => CategoryType::Expense,
                'color' => '#4f46e5',
                'icon' => 'book',
            ],
            [
                'name' => 'Entretenimiento',
                'type' => CategoryType::Expense,
                'color' => '#db2777',
                'icon' => 'film',
            ],
            [
                'name' => 'Compras Personales',
                'type' => CategoryType::Expense,
                'color' => '#d97706',
                'icon' => 'shopping-bag',
            ],
            [
                'name' => 'Otros Gastos',
                'type' => CategoryType::Expense,
                'color' => '#64748b',
                'icon' => 'tag',
            ],
        ];
    }
}
