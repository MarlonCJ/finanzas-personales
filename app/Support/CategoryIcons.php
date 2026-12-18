<?php

declare(strict_types=1);

namespace App\Support;

final class CategoryIcons
{
    /**
     * Catálogo de íconos SVG profesionales (estilo trazo limpio 24x24).
     *
     * @return array<string, array{label: string, group: string, paths: string}>
     */
    public static function all(): array
    {
        return [
            // Finanzas e Ingresos
            'briefcase' => [
                'label' => 'Trabajo / Salario',
                'group' => 'Finanzas',
                'paths' => '<rect width="20" height="14" x="2" y="7" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
            ],
            'laptop' => [
                'label' => 'Freelance / Tecnología',
                'group' => 'Finanzas',
                'paths' => '<path d="M20 16V7a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v9m16 0H4m16 0 1.28 2.55a1 1 0 0 1-.9 1.45H3.62a1 1 0 0 1-.9-1.45L4 16"/>',
            ],
            'trending-up' => [
                'label' => 'Inversiones',
                'group' => 'Finanzas',
                'paths' => '<polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/>',
            ],
            'wallet' => [
                'label' => 'Billetera / Efectivo',
                'group' => 'Finanzas',
                'paths' => '<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>',
            ],
            'banknote' => [
                'label' => 'Dinero / Bonos',
                'group' => 'Finanzas',
                'paths' => '<rect width="20" height="12" x="2" y="6" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 12h.01M18 12h.01"/>',
            ],
            'piggy-bank' => [
                'label' => 'Ahorro',
                'group' => 'Finanzas',
                'paths' => '<path d="M19 5c-1.5 0-2.8 1.4-3 2-3.5-1.5-11-.3-11 5 0 1.8 0 3 2 4.5V20h4v-2h3v2h4v-4c1-.5 1.7-1 2-2h2v-4h-2c0-1-.5-1.5-1-2V5z"/><path d="M2 9v1c0 1.1.9 2 2 2h1"/><path d="M16 11h.01"/>',
            ],
            'credit-card' => [
                'label' => 'Tarjeta / Crédito',
                'group' => 'Finanzas',
                'paths' => '<rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/>',
            ],
            'percent' => [
                'label' => 'Impuestos / Intereses',
                'group' => 'Finanzas',
                'paths' => '<line x1="19" x2="5" y1="5" y2="19"/><circle cx="6.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/>',
            ],
            'gift' => [
                'label' => 'Regalos',
                'group' => 'Finanzas',
                'paths' => '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13"/><path d="M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7"/><path d="M7.5 8a2.5 2.5 0 0 1 0-5A4.8 8 0 0 1 12 8a4.8 8 0 0 1 4.5-5 2.5 2.5 0 0 1 0 5"/>',
            ],
            'plus-circle' => [
                'label' => 'Otros ingresos',
                'group' => 'Finanzas',
                'paths' => '<circle cx="12" cy="12" r="10"/><path d="M8 12h8"/><path d="M12 8v8"/>',
            ],

            // Hogar y Servicios
            'home' => [
                'label' => 'Vivienda / Hogar',
                'group' => 'Hogar',
                'paths' => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
            ],
            'key' => [
                'label' => 'Arriendo / Hipoteca',
                'group' => 'Hogar',
                'paths' => '<circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6"/><path d="m15.5 7.5 3 3L22 7l-3-3"/>',
            ],
            'zap' => [
                'label' => 'Servicios / Energía',
                'group' => 'Hogar',
                'paths' => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
            ],
            'wifi' => [
                'label' => 'Internet / Telefonía',
                'group' => 'Hogar',
                'paths' => '<path d="M12 20h.01"/><path d="M2 8.82a15 15 0 0 1 20 0"/><path d="M5 12.859a10 10 0 0 1 14 0"/><path d="M8.5 16.429a5 5 0 0 1 7 0"/>',
            ],
            'wrench' => [
                'label' => 'Mantenimiento',
                'group' => 'Hogar',
                'paths' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
            ],

            // Alimentación y Compras
            'utensils' => [
                'label' => 'Alimentación',
                'group' => 'Consumo',
                'paths' => '<path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>',
            ],
            'shopping-cart' => [
                'label' => 'Supermercado',
                'group' => 'Consumo',
                'paths' => '<circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/>',
            ],
            'coffee' => [
                'label' => 'Restaurantes y Café',
                'group' => 'Consumo',
                'paths' => '<path d="M10 2v2"/><path d="M14 2v2"/><path d="M16 8a1 1 0 0 1 1 1v8a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V9a1 1 0 0 1 1-1h14a4 4 0 1 1 0 8h-1"/><path d="M6 2v2"/>',
            ],
            'shopping-bag' => [
                'label' => 'Compras / Ropa',
                'group' => 'Consumo',
                'paths' => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>',
            ],

            // Transporte y Viajes
            'car' => [
                'label' => 'Vehículo',
                'group' => 'Transporte',
                'paths' => '<path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/>',
            ],
            'bus' => [
                'label' => 'Transporte Público',
                'group' => 'Transporte',
                'paths' => '<path d="M8 6v6"/><path d="M15 6v6"/><path d="M2 12h19.6"/><path d="M18 18h3s.5-1.7.8-2.8c.1-.4.2-.8.2-1.2 0-.4-.1-.8-.2-1.2l-1.4-5C20.1 6.8 19.1 6 18 6H4a2 2 0 0 0-2 2v10h3"/><circle cx="7" cy="18" r="2"/><path d="M9 18h5"/><circle cx="16" cy="18" r="2"/>',
            ],
            'fuel' => [
                'label' => 'Combustible',
                'group' => 'Transporte',
                'paths' => '<line x1="3" x2="15" y1="22" y2="22"/><line x1="4" x2="14" y1="9" y2="9"/><path d="M14 22V4a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v18"/><path d="M14 13h2a2 2 0 0 1 2 2v2a2 2 0 0 0 2 2h0a2 2 0 0 0 2-2V9.83a2 2 0 0 0-.59-1.42L18 5"/>',
            ],
            'plane' => [
                'label' => 'Viajes / Vacaciones',
                'group' => 'Transporte',
                'paths' => '<path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/>',
            ],

            // Bienestar, Educación y Estilo de Vida
            'heart' => [
                'label' => 'Salud y Bienestar',
                'group' => 'Estilo de vida',
                'paths' => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>',
            ],
            'pill' => [
                'label' => 'Farmacia / Medicina',
                'group' => 'Estilo de vida',
                'paths' => '<path d="m10.5 20.5 10-10a4.95 4.95 0 1 0-7-7l-10 10a4.95 4.95 0 1 0 7 7Z"/><path d="m8.5 8.5 7 7"/>',
            ],
            'dumbbell' => [
                'label' => 'Gimnasio / Deporte',
                'group' => 'Estilo de vida',
                'paths' => '<path d="m6.5 6.5 11 11"/><path d="m21 21-1-1"/><path d="m3 3 1 1"/><path d="m18 22 4-4"/><path d="m2 6 4-4"/><path d="m3 10 7-7"/><path d="m14 21 7-7"/>',
            ],
            'book' => [
                'label' => 'Educación / Libros',
                'group' => 'Estilo de vida',
                'paths' => '<path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/>',
            ],
            'graduation-cap' => [
                'label' => 'Estudios / Cursos',
                'group' => 'Estilo de vida',
                'paths' => '<path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>',
            ],
            'film' => [
                'label' => 'Entretenimiento',
                'group' => 'Estilo de vida',
                'paths' => '<rect width="18" height="18" x="3" y="3" rx="2"/><path d="M7 3v18"/><path d="M3 7.5h4"/><path d="M3 12h18"/><path d="M3 16.5h4"/><path d="M17 3v18"/><path d="M17 7.5h4"/><path d="M17 16.5h4"/>',
            ],
            'music' => [
                'label' => 'Música / Suscripciones',
                'group' => 'Estilo de vida',
                'paths' => '<path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>',
            ],
            'paw-print' => [
                'label' => 'Mascotas',
                'group' => 'Estilo de vida',
                'paths' => '<circle cx="11" cy="4" r="2"/><circle cx="18" cy="8" r="2"/><circle cx="20" cy="16" r="2"/><path d="M9 10a5 5 0 0 1 5 5v3.5a3.5 3.5 0 0 1-6.84 1.045Q6.52 17.48 4.46 16.84A3.5 3.5 0 0 1 5.5 10Z"/>',
            ],
            'baby' => [
                'label' => 'Familia / Hijos',
                'group' => 'Estilo de vida',
                'paths' => '<path d="M9 12h.01"/><path d="M15 12h.01"/><path d="M10 16c.5.3 1.2.5 2 .5s1.5-.2 2-.5"/><path d="M19 6.3a9 9 0 0 1 1.8 3.9 2 2 0 0 1 0 3.6 9 9 0 0 1-17.6 0 2 2 0 0 1 0-3.6A9 9 0 0 1 12 3c2 0 3.5 1.1 3.5 2.5s-.9 2.5-2 2.5c-.8 0-1.5-.4-1.5-1"/>',
            ],
            'shield' => [
                'label' => 'Seguros / Protección',
                'group' => 'Estilo de vida',
                'paths' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>',
            ],
            'tag' => [
                'label' => 'General / Otros',
                'group' => 'Estilo de vida',
                'paths' => '<path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/>',
            ],
        ];
    }

    public static function paths(?string $name): string
    {
        $icons = self::all();

        if ($name !== null && isset($icons[$name])) {
            return $icons[$name]['paths'];
        }

        return $icons['tag']['paths'];
    }

    /**
     * Paleta de colores recomendados para categorías.
     *
     * @return list<string>
     */
    public static function colorPresets(): array
    {
        return [
            '#0f766e',
            '#059669',
            '#0284c7',
            '#2563eb',
            '#4f46e5',
            '#7c3aed',
            '#db2777',
            '#dc2626',
            '#ea580c',
            '#d97706',
            '#16a34a',
            '#64748b',
        ];
    }
}
