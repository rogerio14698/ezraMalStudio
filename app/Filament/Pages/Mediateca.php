<?php

namespace App\Filament\Pages;

use App\Filament\Resources\ActividadResource;
use App\Filament\Resources\ArticuloResource;
use App\Filament\Resources\GaleriaColeccionResource;
use App\Filament\Resources\HeaderResource;
use App\Filament\Resources\TallerResource;
use App\Models\Articulos\Articulos;
use App\Models\CMSPaginas\Header;
use App\Models\Galerias\Galeria;
use App\Models\Galerias\GaleriaColeccion;
use App\Models\Seccion;
use App\Models\Servicios\Actividades;
use App\Models\Servicios\Taller;
use App\Support\Media;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

/**
 * Mediateca: vista previa de TODAS las imágenes subidas a la web,
 * de cualquier sección, con su formato, tamaños y enlace para editarlas.
 * Solo lectura: las altas, cambios y bajas se hacen en cada CRUD.
 */
class Mediateca extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-squares-2x2';

    protected static ?string $navigationGroup = 'Galería';

    protected static ?int $navigationSort = 99;

    protected static ?string $navigationLabel = 'Mediateca';

    protected static ?string $title = 'Mediateca · imágenes de la web';

    protected static ?string $slug = 'mediateca';

    protected static string $view = 'filament.pages.mediateca';

    /** Origen seleccionado en el filtro ('todas' o una clave de origenes()). */
    public string $origen = 'todas';

    /**
     * @return array<string, string> clave => etiqueta
     */
    public function origenes(): array
    {
        return collect($this->fuentes())->map(fn (array $fuente) => $fuente['label'])->all();
    }

    /**
     * @return Collection<int, array{origen: string, titulo: string, thumb: ?string, original: ?string, editar: ?string, medidas: ?string, formatos: string}>
     */
    public function imagenes(): Collection
    {
        return collect($this->fuentes())
            ->filter(fn (array $fuente, string $clave) => $this->origen === 'todas' || $this->origen === $clave)
            ->flatMap(fn (array $fuente) => $fuente['model']::query()
                ->latest('id')
                ->get()
                ->flatMap(fn ($registro) => collect($fuente['campos'])
                    ->filter(fn (string $variantes, string $campo) => filled($registro->{$campo}))
                    ->map(fn (string $variantes, string $campo) => $this->tarjeta($fuente, $registro, $campo, $registro->{$variantes}))
                    ->values()))
            ->values();
    }

    /**
     * @return array<string, array{label: string, model: class-string, campos: array<string, string>, titulo: callable, editar: callable}>
     */
    private function fuentes(): array
    {
        return [
            'galeria' => [
                'label' => 'Galería',
                'model' => Galeria::class,
                'campos' => ['image' => 'image_variants', 'video_poster' => 'video_poster_variants'],
                'titulo' => fn (Galeria $r) => $r->title ?: $r->alt_text,
                'editar' => fn (Galeria $r) => GaleriaColeccionResource::getUrl('edit', ['record' => $r->coleccion_id]),
            ],
            'colecciones' => [
                'label' => 'Portadas de colección',
                'model' => GaleriaColeccion::class,
                'campos' => ['portada' => 'portada_variants'],
                'titulo' => fn (GaleriaColeccion $r) => $r->titulo,
                'editar' => fn (GaleriaColeccion $r) => GaleriaColeccionResource::getUrl('edit', ['record' => $r]),
            ],
            'talleres' => [
                'label' => 'Talleres',
                'model' => Taller::class,
                'campos' => ['image' => 'image_variants', 'video_poster' => 'video_poster_variants'],
                'titulo' => fn (Taller $r) => $r->title,
                'editar' => fn (Taller $r) => TallerResource::getUrl('edit', ['record' => $r]),
            ],
            'actividades' => [
                'label' => 'Actividades',
                'model' => Actividades::class,
                'campos' => ['image' => 'image_variants', 'video_poster' => 'video_poster_variants'],
                'titulo' => fn (Actividades $r) => $r->title,
                'editar' => fn (Actividades $r) => ActividadResource::getUrl('edit', ['record' => $r]),
            ],
            'articulos' => [
                'label' => 'Artículos',
                'model' => Articulos::class,
                'campos' => ['image' => 'image_variants', 'video_poster' => 'video_poster_variants'],
                'titulo' => fn (Articulos $r) => $r->title,
                'editar' => fn (Articulos $r) => ArticuloResource::getUrl('edit', ['record' => $r]),
            ],
            'cabecera' => [
                'label' => 'Cabecera y portada',
                'model' => Header::class,
                'campos' => ['background' => 'background_variants'],
                'titulo' => fn (Header $r) => $r->title,
                'editar' => fn (Header $r) => HeaderResource::getUrl('edit', ['record' => $r]),
            ],
            'secciones' => [
                'label' => 'Secciones de la portada',
                'model' => Seccion::class,
                'campos' => ['imagen' => 'imagen_variants'],
                'titulo' => fn (Seccion $r) => $r->titulo ?: ucfirst($r->clave),
                'editar' => fn (Seccion $r) => AjustesWeb::getUrl(),
            ],
        ];
    }

    private function tarjeta(array $fuente, $registro, string $campo, ?array $variantes): array
    {
        $formatos = collect($variantes['sources'] ?? [])
            ->map(fn (array $tamanos, string $formato) => strtoupper($formato).' ×'.count($tamanos))
            ->implode(' · ');

        $titulo = ($fuente['titulo'])($registro);

        return [
            'origen' => $fuente['label'].(str_contains($campo, 'poster') ? ' · póster de vídeo' : ''),
            'titulo' => filled($titulo) ? (string) $titulo : 'Sin título',
            'thumb' => Media::thumbUrl($registro->{$campo}, $variantes),
            'original' => Media::url($registro->{$campo}),
            'editar' => ($fuente['editar'])($registro),
            'medidas' => isset($variantes['width']) ? $variantes['width'].' × '.$variantes['height'].' px' : null,
            'formatos' => $formatos ?: 'Sin optimizar (se usa el original)',
        ];
    }
}
