<?php

namespace App\Filament\Pages;

use App\Models\CMSPaginas\Footer;
use App\Models\CMSPaginas\Header;
use App\Models\Galerias\Galeria;
use App\Models\Galerias\GaleriaColeccion;
use App\Models\SEO\SeoPage;
use App\Models\SEO\SeoSetting;
use App\Services\Media\MediaOptimizationService;
use App\Support\Media;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\HtmlString;

/**
 * Todo el SEO de la web en un solo lugar, en forma de árbol desplegable:
 *
 *   SEO
 *   ├─ Global                (metaetiquetas por defecto)
 *   ├─ Cabecera              (respaldo del SEO de la portada)
 *   ├─ Pie de página         (respaldo del SEO de contacto)
 *   ├─ Páginas               (portada, talleres, galería…)
 *   └─ Galería
 *       └─ Colección
 *           └─ Foto          (título y texto alternativo)
 *
 * Google Ads, Analytics y scripts siguen en "Seguimiento" (AjustesSeo).
 */
class Seo extends Page implements HasForms
{
    use InteractsWithForms;

    private const GLOBAL_FIELDS = ['site_name', 'title_separator', 'default_title', 'default_description', 'default_keywords', 'default_og_image', 'robots'];

    private const PAGE_FIELDS = ['meta_title', 'meta_description', 'meta_keywords', 'canonical_url', 'og_image', 'is_indexable'];

    protected static ?string $navigationIcon = 'heroicon-o-magnifying-glass-circle';

    protected static ?string $navigationGroup = 'SEO y marketing';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'SEO';

    protected static ?string $title = 'SEO de la web';

    protected static ?string $slug = 'seo';

    protected static string $view = 'filament.pages.formulario';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $setting = SeoSetting::query()->first();
        $header = Header::query()->latest('id')->first();
        $footer = Footer::current();

        $this->form->fill([
            'global' => $setting
                ? Arr::only($setting->attributesToArray(), self::GLOBAL_FIELDS)
                : ['site_name' => config('app.name'), 'title_separator' => '·', 'robots' => 'index, follow'],
            'header' => ['seo_title' => $header?->seo_title, 'seo_description' => $header?->seo_description],
            'footer' => ['seo_title' => $footer?->seo_title, 'seo_description' => $footer?->seo_description],
            'paginas' => collect(SeoPage::PAGES)->map(fn ($label, $key) => Arr::only(
                SeoPage::forKey($key)?->attributesToArray() ?? ['is_indexable' => true],
                self::PAGE_FIELDS,
            ))->all(),
            'colecciones' => $this->colecciones()->mapWithKeys(fn (GaleriaColeccion $c) => [
                $c->id => ['seo_title' => $c->seo_title, 'seo_description' => $c->seo_description],
            ])->all(),
            'fotos' => $this->fotos()->mapWithKeys(fn (Galeria $g) => [
                $g->id => ['title' => $g->title, 'alt_text' => $g->alt_text],
            ])->all(),
        ]);
    }

    public function form(Form $form): Form
    {
        $hayCabecera = Header::query()->exists();
        $hayPie = Footer::query()->exists();

        return $form
            ->statePath('data')
            ->schema([
                Placeholder::make('seguimiento')
                    ->hiddenLabel()
                    ->content(new HtmlString(
                        'Aquí se edita el SEO de todo el sitio, de lo general a lo concreto. '
                        .'Google Ads, Analytics y scripts están en <a href="'.e(AjustesSeo::getUrl()).'" class="underline">Seguimiento</a>.'
                    )),

                Section::make('Global')
                    ->description('Metaetiquetas por defecto: se usan en cualquier página que no tenga las suyas.')
                    ->icon('heroicon-o-globe-alt')
                    ->collapsible()
                    ->columns(2)
                    ->schema([
                        TextInput::make('global.site_name')->label('Nombre del sitio')->placeholder('ExitStudio')->required()->maxLength(255),
                        Select::make('global.title_separator')
                            ->label('Separador del título')
                            ->options(['·' => '·  (Talleres · ExitStudio)', '|' => '|  (Talleres | ExitStudio)', '-' => '-  (Talleres - ExitStudio)', '—' => '—  (Talleres — ExitStudio)'])
                            ->native(false)
                            ->required(),
                        TextInput::make('global.default_title')->label('Título por defecto')->placeholder('Estudio de pintura y dibujo en Madrid')->helperText('Máx. 70 caracteres.')->maxLength(70),
                        TextInput::make('global.default_keywords')->label('Palabras clave')->placeholder('estudio de arte, clases de pintura')->maxLength(255),
                        Textarea::make('global.default_description')->label('Descripción por defecto')->helperText('Entre 120 y 160 caracteres.')->rows(2)->maxLength(160)->columnSpanFull(),
                        Select::make('global.robots')
                            ->label('Indexación en buscadores')
                            ->options(['index, follow' => 'Indexar y seguir enlaces (recomendado)', 'noindex, follow' => 'No indexar, pero seguir enlaces', 'noindex, nofollow' => 'No indexar nada (web en pruebas)'])
                            ->native(false)
                            ->required(),
                        FileUpload::make('global.default_og_image')
                            ->label('Imagen para redes por defecto (Open Graph)')
                            ->image()->imageEditor()->imageEditorAspectRatios(['1.91:1'])->maxSize(2048)
                            ->disk(config('media.disk'))->directory('seo')->visibility('public'),
                    ]),

                Section::make('Cabecera')
                    ->description($hayCabecera ? 'Se usa como SEO de la portada si "Páginas → Portada" está vacío.' : 'Guarda primero Web → Ajustes de la web para poder editar este SEO.')
                    ->icon('heroicon-o-window')
                    ->collapsible()
                    ->collapsed()
                    ->columns(2)
                    ->schema($this->camposSeo('header', $hayCabecera)),

                Section::make('Pie de página')
                    ->description($hayPie ? 'Se usa como SEO de contacto si "Páginas → Contacto" está vacío.' : 'Guarda primero Web → Ajustes de la web para poder editar este SEO.')
                    ->icon('heroicon-o-bars-3-bottom-left')
                    ->collapsible()
                    ->collapsed()
                    ->columns(2)
                    ->schema($this->camposSeo('footer', $hayPie)),

                Section::make('Páginas')
                    ->description('SEO de cada página. Lo que dejes vacío hereda del Global.')
                    ->icon('heroicon-o-document-text')
                    ->collapsible()
                    ->collapsed()
                    ->schema(collect(SeoPage::PAGES)->map(fn ($label, $key) => Section::make($label)
                        ->collapsible()
                        ->collapsed()
                        ->columns(2)
                        ->schema([
                            TextInput::make("paginas.{$key}.meta_title")->label('Título SEO')->helperText('Máx. 70 caracteres.')->maxLength(70),
                            TextInput::make("paginas.{$key}.meta_keywords")->label('Palabras clave')->maxLength(255),
                            Textarea::make("paginas.{$key}.meta_description")->label('Descripción SEO')->helperText('Entre 120 y 160 caracteres.')->rows(2)->maxLength(160)->columnSpanFull(),
                            TextInput::make("paginas.{$key}.canonical_url")->label('URL canónica')->url()->maxLength(255),
                            Toggle::make("paginas.{$key}.is_indexable")->label('Permitir que Google la indexe')->default(true),
                            FileUpload::make("paginas.{$key}.og_image")->label('Imagen para redes (Open Graph)')
                                ->image()->imageEditor()->imageEditorAspectRatios(['1.91:1'])->maxSize(2048)
                                ->disk(config('media.disk'))->directory('seo')->visibility('public')->columnSpanFull(),
                        ]))->values()->all()),

                Section::make('Galería')
                    ->description('Cada colección con su SEO y, dentro, el título y el texto alternativo de cada foto.')
                    ->icon('heroicon-o-photo')
                    ->collapsible()
                    ->collapsed()
                    ->schema($this->colecciones()->isEmpty()
                        ? [Placeholder::make('galeria_vacia')->hiddenLabel()->content('Todavía no hay colecciones. Créalas en Galería → Colecciones.')]
                        : $this->colecciones()->map(fn (GaleriaColeccion $coleccion) => $this->nodoColeccion($coleccion))->all()),
            ]);
    }

    /** @return array<Action> */
    protected function getFormActions(): array
    {
        return [
            Action::make('save')->label('Guardar SEO')->submit('save'),
        ];
    }

    public function save(): void
    {
        $data = $this->form->getState();

        try {
            DB::transaction(function () use ($data) {
                $this->guardarGlobal($data['global'] ?? []);

                Header::query()->latest('id')->first()?->fill(Arr::only($data['header'] ?? [], ['seo_title', 'seo_description']))->save();
                Footer::current()?->fill(Arr::only($data['footer'] ?? [], ['seo_title', 'seo_description']))->save();

                foreach ($data['paginas'] ?? [] as $key => $valores) {
                    $this->guardarPagina($key, $valores);
                }

                foreach ($this->colecciones() as $coleccion) {
                    $coleccion->fill(Arr::only($data['colecciones'][$coleccion->id] ?? [], ['seo_title', 'seo_description']))->save();
                }

                foreach ($this->fotos() as $foto) {
                    $foto->fill(Arr::only($data['fotos'][$foto->id] ?? [], ['title', 'alt_text']))->save();
                }
            });

            Notification::make()->success()->title('SEO guardado')->send();
        } catch (\Throwable $e) {
            Log::error('No se pudo guardar el SEO', ['error' => $e->getMessage()]);

            Notification::make()
                ->danger()
                ->title('No se pudo guardar el SEO')
                ->body('Inténtalo de nuevo. Si se repite, revisa storage/logs/laravel.log.')
                ->send();
        }
    }

    /** @return array<int, \Filament\Forms\Components\Component> */
    private function camposSeo(string $ruta, bool $activo): array
    {
        return [
            TextInput::make("{$ruta}.seo_title")->label('Título SEO')->helperText('Máx. 70 caracteres.')->maxLength(70)->disabled(! $activo),
            Textarea::make("{$ruta}.seo_description")->label('Descripción SEO')->helperText('Entre 120 y 160 caracteres.')->rows(2)->maxLength(160)->disabled(! $activo),
        ];
    }

    private function nodoColeccion(GaleriaColeccion $coleccion): Section
    {
        $fotos = $this->fotos()->where('coleccion_id', $coleccion->id);

        return Section::make($coleccion->titulo.' · '.$fotos->count().' '.($fotos->count() === 1 ? 'elemento' : 'elementos'))
            ->collapsible()
            ->collapsed()
            ->schema([
                Grid::make(2)->schema([
                    TextInput::make("colecciones.{$coleccion->id}.seo_title")->label('Título SEO de la colección')->maxLength(70),
                    Textarea::make("colecciones.{$coleccion->id}.seo_description")->label('Descripción SEO de la colección')->rows(2)->maxLength(160),
                ]),
                ...$fotos->map(fn (Galeria $foto) => $this->nodoFoto($foto))->values()->all(),
            ]);
    }

    private function nodoFoto(Galeria $foto): Section
    {
        $miniatura = $foto->image
            ? Media::thumbUrl($foto->image, $foto->image_variants)
            : Media::thumbUrl($foto->video_poster, $foto->video_poster_variants);

        return Section::make(($foto->title ?: $foto->alt_text) ?: 'Elemento #'.$foto->id)
            ->description($foto->tipo->getLabel())
            ->collapsible()
            ->collapsed()
            ->columns(3)
            ->schema([
                Placeholder::make("foto_{$foto->id}_vista")
                    ->hiddenLabel()
                    ->content(new HtmlString($miniatura
                        ? '<img src="'.e($miniatura).'" alt="" loading="lazy" style="max-width:100%;max-height:120px;border-radius:.5rem">'
                        : '<em>Sin imagen</em>')),
                TextInput::make("fotos.{$foto->id}.title")->label('Título')->maxLength(255),
                TextInput::make("fotos.{$foto->id}.alt_text")
                    ->label('Texto alternativo (alt)')
                    ->helperText('Describe lo que se ve, sin "imagen de…". Máx. 150 caracteres.')
                    ->maxLength(150),
            ]);
    }

    /** @param  array<string, mixed>  $valores */
    private function guardarGlobal(array $valores): void
    {
        $setting = SeoSetting::query()->firstOrNew();
        $anterior = $setting->default_og_image;

        $setting->fill(Arr::only($valores, self::GLOBAL_FIELDS))->save();

        if ($anterior && $anterior !== $setting->default_og_image) {
            app(MediaOptimizationService::class)->deleteFiles($anterior);
        }
    }

    /** @param  array<string, mixed>  $valores */
    private function guardarPagina(string $key, array $valores): void
    {
        $valores = Arr::only($valores, self::PAGE_FIELDS);
        $pagina = SeoPage::forKey($key);
        $hayTexto = collect(Arr::except($valores, 'is_indexable'))->filter(fn ($v) => filled($v))->isNotEmpty();

        if (! $pagina && ! $hayTexto && ($valores['is_indexable'] ?? true)) {
            return;
        }

        $pagina ??= new SeoPage(['page_key' => $key]);
        $anterior = $pagina->og_image;

        $pagina->fill($valores + ['is_indexable' => true])->save();

        if ($anterior && $anterior !== $pagina->og_image) {
            app(MediaOptimizationService::class)->deleteFiles($anterior);
        }
    }

    private function colecciones()
    {
        return GaleriaColeccion::query()->orderBy('orden')->orderBy('id')->get();
    }

    private function fotos()
    {
        return Galeria::query()->where('tipo', '!=', 'pdf')->orderBy('coleccion_id')->orderBy('orden')->get();
    }
}
