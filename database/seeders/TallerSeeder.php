<?php

namespace Database\Seeders;

use App\Enums\EstadoPublicacion;
use App\Enums\Publico;
use App\Models\Servicios\Taller;
use Database\Seeders\Concerns\CopiaImagenMuestra;
use Illuminate\Database\Seeder;

/**
 * Talleres de ejemplo. Se gestionan en Contenido → Talleres.
 * Todos usan la imagen de muestra (resources/img) hasta que subas las definitivas.
 */
class TallerSeeder extends Seeder
{
    use CopiaImagenMuestra;

    public function run(): void
    {
        if (Taller::query()->exists()) {
            return;
        }

        $talleres = [
            [
                'publico' => Publico::Adultos,
                'category' => 'Técnica clásica y contemporánea',
                'title' => 'Óleo y veladuras',
                'summary' => 'Construye atmósferas, trabaja el retrato expresivo y domina los tiempos de secado sobre lienzo.',
                'tags' => ['Teoría del color aplicada', 'Retrato y figura humana', 'Soportes rígidos y tela'],
            ],
            [
                'publico' => Publico::Adultos,
                'category' => 'Agua y mancha',
                'title' => 'Acuarela y gouache',
                'summary' => 'Pigmento, agua e ilustración narrativa. Para soltar el trazo y perder el miedo al papel en blanco.',
                'tags' => ['Húmedo sobre húmedo', 'Cuaderno de artista', 'Ilustración experimental'],
            ],
            [
                'publico' => Publico::Adultos,
                'category' => 'Textura y volumen',
                'title' => 'Acrílico y técnica mixta',
                'summary' => 'Collage, pasteles grasos, tintas y acrílico en gran formato para mezclar lenguajes.',
                'tags' => ['Transferencia de imágenes', 'Texturas con cargas minerales', 'Proyecto personal'],
            ],
            [
                'publico' => Publico::Infancias,
                'category' => '5 a 9 años',
                'title' => 'Exploradores del color',
                'summary' => 'Iniciación a la pintura con juego, pigmentos naturales, estampación y personajes propios.',
                'tags' => ['Psicomotricidad fina', 'Cuentos ilustrados', 'Materiales no tóxicos'],
            ],
            [
                'publico' => Publico::Infancias,
                'category' => '10 a 15 años',
                'title' => 'Laboratorio juvenil',
                'summary' => 'Cómic, acrílico, acuarela y fanzines en un espacio para probar sin miedo a equivocarse.',
                'tags' => ['Narrativa gráfica', 'Iniciación al lienzo', 'Fanzine colectivo'],
            ],
            [
                'publico' => Publico::Infancias,
                'category' => 'Sábados',
                'title' => 'Talleres en familia',
                'summary' => 'Sesiones de sábado por la mañana para pintar a cuatro manos y llevaros el proyecto a casa.',
                'tags' => ['Murales colaborativos', 'Cerámica fría y pintura', 'Materiales incluidos'],
            ],
        ];

        foreach ($talleres as $i => $taller) {
            Taller::create($taller + [
                'image' => $this->imagenMuestra('talleres', 'muestra-'.($i + 1)),
                'image_alt' => 'Imagen de muestra de ExitStudio',
                'status' => EstadoPublicacion::Publicado,
                'orden' => $i + 1,
            ]);
        }
    }
}
