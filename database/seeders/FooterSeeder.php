<?php

namespace Database\Seeders;

use App\Models\CMSPaginas\Footer;
use Illuminate\Database\Seeder;

/**
 * Pie de página y contacto. Se edita en Web → Ajustes de la web → Pie y contacto
 * (el teléfono, en la pestaña Menú).
 */
class FooterSeeder extends Seeder
{
    public function run(): void
    {
        $footer = Footer::query()->latest('id')->first() ?? new Footer;

        // Rellena solo lo que esté vacío: no pisa lo que ya hayas guardado en el panel.
        foreach ([
            'title' => 'ExitStudio',
            'phone' => '666 666 666',
            'address' => 'Linares, Jaén',
            'horario' => [
                ['dias' => 'Martes a viernes', 'horas' => '10:30 – 20:30'],
                ['dias' => 'Sábados', 'horas' => '10:00 – 14:00 (monográficos)'],
                ['dias' => 'Domingo y lunes', 'horas' => 'Cerrado'],
            ],
        ] as $campo => $valor) {
            if (blank($footer->{$campo})) {
                $footer->{$campo} = $valor;
            }
        }

        $footer->save();
    }
}
