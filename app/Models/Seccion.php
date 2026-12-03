<?php

namespace App\Models;

use App\Models\Concerns\HasOptimizedMedia;
use Illuminate\Database\Eloquent\Model;

/**
 * Textos e imagen de una sección de la portada. Se identifica por su clave:
 * Seccion::clave('visita'). Se edita en Web → Ajustes de la web → Secciones.
 */
class Seccion extends Model
{
    use HasOptimizedMedia;

    public const CLAVES = ['visita', 'talleres', 'galeria', 'manifiesto', 'contacto'];

    protected $table = 'secciones';

    protected $fillable = [
        'clave',
        'etiqueta',
        'titulo',
        'texto',
        'imagen',
        'imagen_alt',
        'datos',
        'etiquetas',
    ];

    protected array $optimizedImages = ['imagen' => 'imagen_variants'];

    protected function casts(): array
    {
        return [
            'imagen_variants' => 'array',
            'datos' => 'array',
            'etiquetas' => 'array',
        ];
    }
}
