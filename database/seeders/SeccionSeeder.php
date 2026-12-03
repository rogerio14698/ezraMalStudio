<?php

namespace Database\Seeders;

use App\Models\Seccion;
use Database\Seeders\Concerns\CopiaImagenMuestra;
use Illuminate\Database\Seeder;

/**
 * Textos de las secciones de la portada. Se editan en Web → Ajustes de la web → Secciones.
 * Lo que va entre *asteriscos* sale en cursiva.
 */
class SeccionSeeder extends Seeder
{
    use CopiaImagenMuestra;

    public function run(): void
    {
        if (Seccion::query()->exists()) {
            return;
        }

        Seccion::create([
            'clave' => 'visita',
            'etiqueta' => 'El taller',
            'titulo' => 'Horarios y *cómo llegar*',
            'texto' => 'Las clases son con reserva previa. Si quieres conocer el taller antes, ven en horario de mañana.',
            'imagen' => $this->imagenMuestra('secciones', 'visita'),
            'imagen_alt' => 'Imagen de muestra de ExitStudio',
            'datos' => [
                ['valor' => '2 h', 'texto' => 'por clase'],
                ['valor' => '1 día', 'texto' => 'por semana'],
                ['valor' => 'Reducidos', 'texto' => 'grupos de 8 personas como máximo'],
                ['valor' => '0', 'texto' => 'experiencia necesaria para empezar'],
            ],
        ]);

        Seccion::create([
            'clave' => 'talleres',
            'etiqueta' => 'Qué vas a aprender',
            'titulo' => 'Talleres por técnica *y edad*',
            'texto' => 'Grupos de 8 personas como máximo, con seguimiento según tu nivel.',
        ]);

        Seccion::create([
            'clave' => 'galeria',
            'etiqueta' => 'Galería',
            'titulo' => 'Obra del estudio *y del taller*',
            'texto' => 'Trabajos del alumnado y sesiones en el taller. Pulsa una imagen para verla en grande.',
        ]);

        Seccion::create([
            'clave' => 'manifiesto',
            'etiqueta' => 'Por qué existimos',
            'titulo' => 'Nacimos como refugio frente a la academia tradicional. Aquí el error es un hallazgo *y el juego, una herramienta.*',
            'etiquetas' => ['Pintura sin miedo', 'Infancias libres', 'Espacio queer', 'Materiales incluidos'],
        ]);

        Seccion::create([
            'clave' => 'contacto',
            'etiqueta' => 'Reservar clase de prueba',
            'titulo' => 'Reserva tu clase de *prueba*',
            'texto' => 'Escríbenos con tu edad (o la de tu peque) y la técnica que te apetece probar. Te respondemos con los huecos libres de la semana.',
        ]);
    }
}
