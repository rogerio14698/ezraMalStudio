<?php

namespace Database\Seeders;

use App\Enums\EstadoPublicacion;
use App\Enums\TipoMedia;
use App\Models\Galerias\Galeria;
use App\Models\Galerias\GaleriaColeccion;
use Database\Seeders\Concerns\CopiaImagenMuestra;
use Illuminate\Database\Seeder;

/**
 * Colección de ejemplo con 6 piezas. Se gestiona en Galería → Colecciones.
 * Las piezas usan la imagen de muestra (resources/img) hasta que subas las definitivas.
 */
class GaleriaSeeder extends Seeder
{
    use CopiaImagenMuestra;

    public function run(): void
    {
        if (GaleriaColeccion::query()->exists()) {
            return;
        }

        $coleccion = GaleriaColeccion::create([
            'titulo' => 'Obra reciente',
            'descripcion' => 'Una muestra de lo que se pinta en el estudio.',
            'estado' => EstadoPublicacion::Publicado,
            'orden' => 1,
        ]);

        foreach (range(1, 6) as $n) {
            Galeria::create([
                'coleccion_id' => $coleccion->id,
                'tipo' => TipoMedia::Imagen,
                'image' => $this->imagenMuestra('galeria', 'muestra-'.$n),
                'alt_text' => 'Imagen de muestra de ExitStudio',
                'is_active' => true,
            ]);
        }
    }
}
