<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Composición guardada de la tarjeta promocional de un taller o actividad.
 */
class Promocion extends Model
{
    protected $table = 'promociones';

    protected $fillable = ['promocionable_type', 'promocionable_id', 'estado'];

    protected function casts(): array
    {
        return ['estado' => 'array'];
    }

    public function promocionable(): MorphTo
    {
        return $this->morphTo();
    }
}
