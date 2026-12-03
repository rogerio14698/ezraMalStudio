<?php

namespace App\Filament\Pages;

use App\Filament\Resources\ActividadResource;
use App\Filament\Resources\TallerResource;
use App\Models\CMSPaginas\Header;
use App\Models\Galerias\Galeria;
use App\Models\Promocion;
use App\Models\Seccion;
use App\Models\Servicios\Actividades;
use App\Models\Servicios\Taller;
use App\Support\Media;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Editor de tarjetas promocionales de un taller o una actividad.
 * Se abre desde Contenido → Talleres/Actividades → "Crear tarjeta".
 *
 * La tarjeta (foto, logo, textos y QR hacia la ficha pública) se compone en el
 * navegador con Fabric.js (resources/js/admin/tarjetas.js) y se descarga como PNG.
 * Aquí solo se preparan los datos de partida y se guarda la composición.
 */
class TarjetaPromocional extends Page
{
    protected static ?string $slug = 'tarjeta-promocional';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $view = 'filament.pages.tarjeta-promocional';

    public string $tipo = 'taller';

    public int $registro = 0;

    public static function getRoutePath(): string
    {
        return '/tarjetas/{tipo}/{registro}';
    }

    public static function urlPara(Model $modelo): string
    {
        return static::getUrl([
            'tipo' => $modelo instanceof Actividades ? 'actividad' : 'taller',
            'registro' => $modelo->getKey(),
        ]);
    }

    public function mount(string $tipo, int $registro): void
    {
        abort_unless(in_array($tipo, ['taller', 'actividad'], true), 404);

        $this->tipo = $tipo;
        $this->registro = $registro;
        $this->servicio();
    }

    public function getTitle(): string|Htmlable
    {
        return 'Tarjeta promocional · '.$this->servicio()->title;
    }

    public function getBreadcrumbs(): array
    {
        $recurso = $this->tipo === 'actividad' ? ActividadResource::class : TallerResource::class;

        return [
            $recurso::getUrl() => $this->tipo === 'actividad' ? 'Actividades' : 'Talleres',
            'Tarjeta promocional',
        ];
    }

    protected function getHeaderActions(): array
    {
        $recurso = $this->tipo === 'actividad' ? ActividadResource::class : TallerResource::class;

        return [
            Action::make('volver')
                ->label('Volver a '.($this->tipo === 'actividad' ? 'actividades' : 'talleres'))
                ->color('gray')
                ->url($recurso::getUrl('edit', ['record' => $this->registro])),
        ];
    }

    private function servicio(): Model
    {
        return ($this->tipo === 'actividad' ? Actividades::class : Taller::class)::query()->findOrFail($this->registro);
    }

    /**
     * Datos que recibe el editor JavaScript.
     *
     * @return array<string, mixed>
     */
    public function configuracion(): array
    {
        $servicio = $this->servicio();
        $header = Header::current();
        $ruta = route($this->tipo === 'actividad' ? 'actividades.show' : 'talleres.show', $servicio->slug, false);
        $base = rtrim((string) config('app.url'), '/');
        $publica = $base.$ruta;

        $fechaHora = $servicio->starts_at?->locale('es')->translatedFormat('l j \d\e F · H:i');
        $precio = filled($servicio->price) ? rtrim(rtrim(number_format((float) $servicio->price, 2, ',', '.'), '0'), ',').' €' : null;

        return [
            'nombre' => config('app.name'),
            'archivo' => Str::slug($servicio->title) ?: 'tarjeta',
            'publicado' => $servicio->status?->value === 'publicado',
            'local' => (bool) preg_match('#//(localhost|127\.0\.0\.1|\[::1\])#', $base),
            'qr' => $publica.'?'.http_build_query(['utm_source' => 'qr', 'utm_medium' => 'tarjeta', 'utm_campaign' => $servicio->slug]),
            'textos' => [
                'etiqueta' => (string) ($servicio->category ?: $servicio->publico?->getLabel()),
                'titulo' => $servicio->title,
                'linea1' => (string) ($fechaHora ? Str::ucfirst($fechaHora) : ($servicio->horario ?: $servicio->duration)),
                'linea2' => implode(' · ', array_filter([$precio, $servicio->plazas ? 'Máx. '.$servicio->plazas.' personas' : null])),
                'url' => preg_replace('#^https?://#', '', $publica),
                'qr' => $publica.'?'.http_build_query(['utm_source' => 'qr', 'utm_medium' => 'tarjeta', 'utm_campaign' => $servicio->slug]),
            ],
            'logo' => [
                'oscuro' => $this->rutaLocal($header?->logo),
                'claro' => $this->rutaLocal($header?->logo_claro),
            ],
            'fotos' => $this->fotos($servicio),
            'estado' => Promocion::query()
                ->where('promocionable_type', $servicio::class)
                ->where('promocionable_id', $servicio->getKey())
                ->value('estado'),
        ];
    }

    /** Fotos entre las que se puede elegir: la del propio contenido, la galería y la foto del taller. */
    private function fotos(Model $servicio): array
    {
        $fotos = [];

        if ($servicio->image) {
            $fotos[] = ['id' => 'principal', 'etiqueta' => 'Foto de este '.($this->tipo === 'actividad' ? 'evento' : 'taller'), 'url' => $this->rutaLocal($servicio->image)];
        }

        Galeria::query()->whereNotNull('image')->orderBy('coleccion_id')->orderBy('orden')->limit(30)->get()
            ->each(function (Galeria $g) use (&$fotos) {
                $fotos[] = ['id' => 'galeria-'.$g->id, 'etiqueta' => 'Galería · '.(($g->title ?: $g->alt_text) ?: '#'.$g->id), 'url' => $this->rutaLocal($g->image)];
            });

        Seccion::query()->whereNotNull('imagen')->get()->each(function (Seccion $s) use (&$fotos) {
            $fotos[] = ['id' => 'seccion-'.$s->clave, 'etiqueta' => 'Sección · '.ucfirst($s->clave), 'url' => $this->rutaLocal($s->imagen)];
        });

        return array_values(array_filter($fotos, fn ($f) => $f['url']));
    }

    /**
     * Ruta relativa al dominio (/storage/…) para que el panel y los archivos sean del
     * mismo origen y el lienzo se pueda exportar sin bloqueos de seguridad (CORS).
     */
    private function rutaLocal(?string $ruta): ?string
    {
        $url = Media::url($ruta);

        if (! $url) {
            return null;
        }

        return Str::startsWith($url, ['http://', 'https://']) && parse_url($url, PHP_URL_HOST) === parse_url((string) config('app.url'), PHP_URL_HOST)
            ? parse_url($url, PHP_URL_PATH)
            : $url;
    }

    /**
     * Guarda la composición (textos, colores, plantilla y posiciones) para reabrirla.
     *
     * @param  array<string, mixed>  $estado
     */
    public function guardar(array $estado): void
    {
        $limpio = Arr::only($estado, ['formato', 'plantilla', 'textos', 'colores', 'logo', 'foto', 'overrides', 'extras', 'visibles']);

        if (strlen((string) json_encode($limpio)) > 60000) {
            Notification::make()->danger()->title('La composición es demasiado grande para guardarla')->send();

            return;
        }

        $servicio = $this->servicio();

        Promocion::query()->updateOrCreate(
            ['promocionable_type' => $servicio::class, 'promocionable_id' => $servicio->getKey()],
            ['estado' => $limpio],
        );

        Notification::make()->success()->title('Composición guardada')->send();
    }
}
