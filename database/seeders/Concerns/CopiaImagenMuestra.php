<?php

namespace Database\Seeders\Concerns;

use Illuminate\Support\Facades\Storage;

/**
 * Copia la imagen de muestra (resources/img) al disco de medios para que cada
 * registro tenga su propio archivo. Al guardar el modelo, HasOptimizedMedia genera
 * las versiones AVIF/WebP, igual que si la hubieras subido desde el panel.
 * Cada registro necesita su copia: al borrar un registro se borra su archivo.
 */
trait CopiaImagenMuestra
{
    protected function imagenMuestra(string $directorio, string $nombre): string
    {
        $origen = resource_path('img/img_muestraExit Studio.jpg');
        $destino = trim($directorio, '/').'/'.$nombre.'.jpg';

        Storage::disk(config('media.disk'))->put($destino, file_get_contents($origen));

        return $destino;
    }
}
