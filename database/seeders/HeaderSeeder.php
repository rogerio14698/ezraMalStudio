<?php

namespace Database\Seeders;

use App\Models\CMSPaginas\Header;
use Illuminate\Database\Seeder;

/**
 * Portada (hero). Se edita en Web → Ajustes de la web → Portada.
 */
class HeaderSeeder extends Seeder
{
    public function run(): void
    {
        if (Header::query()->exists()) {
            return;
        }

        Header::create([
            'subtitle' => 'Estudio de artes plásticas',
            'title' => 'El color no entiende de normas, *solo de expresión.*',
            'description' => 'Clases de óleo, acuarela, acrílico y técnica mixta para personas adultas e infancias. Grupos de 8 personas como máximo y materiales incluidos.',
            'cta_label' => 'Reserva tu plaza',
            'cta_url' => '#contacto',
            'cta2_label' => 'Horarios y talleres',
            'cta2_url' => '#talleres',
            'is_active' => true,
        ]);
    }
}
