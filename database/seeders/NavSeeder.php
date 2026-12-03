<?php

namespace Database\Seeders;

use App\Models\CMSPaginas\Nav;
use Illuminate\Database\Seeder;

/**
 * Enlaces del menú principal. Se editan en Web → Ajustes de la web → Menú.
 */
class NavSeeder extends Seeder
{
    public function run(): void
    {
        if (Nav::query()->exists()) {
            return;
        }

        foreach ([
            ['label' => 'Visítanos', 'url' => '#visita'],
            ['label' => 'Talleres', 'url' => '#talleres'],
            ['label' => 'Galería', 'url' => '#galeria'],
            ['label' => 'Manifiesto', 'url' => '#manifiesto'],
        ] as $orden => $enlace) {
            Nav::create($enlace + ['location' => 'header', 'orden' => $orden + 1, 'open_in_new_tab' => false, 'is_active' => true]);
        }
    }
}
