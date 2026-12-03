<?php

namespace App\Http\Controllers\Pages;

use App\Http\Controllers\Controller;
use App\Models\SEO\SeoSetting;
use App\Models\Servicios\Actividades;
use App\Models\Servicios\Taller;
use App\Support\Media;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;

/**
 * Ficha pública de un taller o una actividad (/talleres/{slug}, /actividades/{slug}).
 * Es el destino del código QR de las tarjetas promocionales. Solo se muestran
 * los publicados; un borrador devuelve 404.
 */
class ServicioController extends Controller
{
    public function taller(string $slug): View
    {
        return $this->mostrar(Taller::query()->publicado()->where('slug', $slug)->firstOrFail(), 'Taller');
    }

    public function actividad(string $slug): View
    {
        return $this->mostrar(Actividades::query()->publicado()->where('slug', $slug)->firstOrFail(), 'Actividad');
    }

    private function mostrar(Model $servicio, string $tipo): View
    {
        $seo = SeoSetting::current();

        return view('ezraStudio.servicio', [
            'servicio' => $servicio,
            'tipo' => $tipo,
            'seoKey' => 'servicio',
            'tituloSeo' => $seo->fullTitle($servicio->seo_title ?: $servicio->title),
            'descripcionSeo' => $servicio->seo_description ?: $servicio->summary ?: $seo->default_description,
            'ogImage' => Media::largeUrl($servicio->image, $servicio->image_variants),
            'asuntoContacto' => 'Información: '.$servicio->title,
        ]);
    }
}
