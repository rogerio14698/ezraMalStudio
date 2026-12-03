<?php

namespace App\Filament\Pages;

use App\Filament\Resources\FooterResource;
use App\Filament\Support\Fields;
use App\Models\CMSPaginas\Footer;
use App\Models\CMSPaginas\Header;
use App\Models\CMSPaginas\Nav;
use App\Models\Seccion;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\TagsInput;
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

/**
 * Ajustes de la web: todo lo que define la identidad y el contacto del sitio
 * en una sola pantalla con pestañas.
 *
 *  - Marca:           logotipo y favicon (tabla headers).
 *  - Portada:         textos y botón del hero (tabla headers).
 *  - Menú:            enlaces del menú principal y del pie (tabla navs).
 *  - Pie y contacto:  nombre, teléfono/WhatsApp, email, dirección, redes y horario (tabla footers).
 *
 * Edita siempre el registro más reciente de cabecera y pie (el que usa la web)
 * y lo crea si todavía no existe.
 */
class AjustesWeb extends Page implements HasForms
{
    use InteractsWithForms;

    private const HEADER_FIELDS = ['title', 'subtitle', 'description', 'cta_label', 'cta_url', 'cta2_label', 'cta2_url', 'logo', 'logo_claro', 'favicon'];

    private const SECCION_FIELDS = ['etiqueta', 'titulo', 'texto', 'imagen', 'imagen_alt', 'datos', 'etiquetas'];

    private const FOOTER_FIELDS = ['title', 'email', 'phone', 'address', 'google_maps_url', 'description', 'copyright', 'redes', 'horario'];

    protected static ?string $navigationIcon = 'heroicon-o-cog-8-tooth';

    protected static ?string $navigationGroup = 'Web';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Ajustes de la web';

    protected static ?string $title = 'Ajustes de la web';

    protected static ?string $slug = 'ajustes-web';

    protected static string $view = 'filament.pages.formulario';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $header = $this->header();
        $footer = $this->footer();

        $this->form->fill([
            'header' => $header
                ? Arr::only($header->attributesToArray(), self::HEADER_FIELDS)
                : [],
            'footer' => $footer
                ? Arr::only($footer->attributesToArray(), self::FOOTER_FIELDS)
                : ['title' => config('app.name')],
            'secciones' => Seccion::query()->get()->mapWithKeys(fn (Seccion $s) => [
                $s->clave => Arr::only($s->attributesToArray(), self::SECCION_FIELDS),
            ])->all(),
            'menu' => Nav::query()->orderBy('location')->orderBy('orden')->get()
                ->map(fn (Nav $nav) => $nav->only(['id', 'label', 'url', 'location', 'open_in_new_tab', 'is_active']))
                ->all(),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->statePath('data')
            ->schema([
                Tabs::make('Ajustes')
                    ->persistTabInQueryString()
                    ->tabs([
                        Tabs\Tab::make('Marca')
                            ->icon('heroicon-o-sparkles')
                            ->schema([
                                Section::make('Logotipo y favicon')
                                    ->description('El logotipo se muestra en la barra de navegación y el favicon en la pestaña del navegador.')
                                    ->columns(2)
                                    ->schema([
                                        FileUpload::make('header.logo')
                                            ->label('Logotipo')
                                            ->placeholder('Arrastra el logo en SVG o PNG transparente')
                                            ->helperText('Mejor SVG: pesa poco y se ve nítido. Se muestra a 36 px de alto. Vacío = punto rojo con el nombre.')
                                            ->acceptedFileTypes(['image/svg+xml', 'image/png', 'image/webp'])
                                            ->maxSize(1024)
                                            ->disk(config('media.disk'))
                                            ->directory('marca')
                                            ->visibility('public'),
                                        FileUpload::make('header.logo_claro')
                                            ->label('Logotipo en versión clara')
                                            ->placeholder('Mismo logo en blanco, PNG transparente')
                                            ->helperText('Solo para las tarjetas promocionales: se usa sobre fondos oscuros. Si no lo subes, el editor tiñe el logo de blanco.')
                                            ->acceptedFileTypes(['image/png', 'image/webp'])
                                            ->maxSize(1024)
                                            ->disk(config('media.disk'))
                                            ->directory('marca')
                                            ->visibility('public'),
                                        FileUpload::make('header.favicon')
                                            ->label('Favicon')
                                            ->placeholder('Icono cuadrado PNG o SVG de 512 × 512 px')
                                            ->helperText('Aparece en la pestaña del navegador. Vacío = favicon.ico por defecto.')
                                            ->acceptedFileTypes(['image/svg+xml', 'image/png', 'image/x-icon', 'image/vnd.microsoft.icon'])
                                            ->maxSize(512)
                                            ->disk(config('media.disk'))
                                            ->directory('marca')
                                            ->visibility('public'),
                                    ]),
                            ]),

                        Tabs\Tab::make('Portada')
                            ->icon('heroicon-o-window')
                            ->schema([
                                Section::make('Textos de la portada')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('header.title')
                                            ->label('Título principal')
                                            ->placeholder('El color no entiende de normas, *solo de expresión.*')
                                            ->helperText('Pon *asteriscos* alrededor de lo que quieras en cursiva y rojo.')
                                            ->required()
                                            ->maxLength(255)
                                            ->columnSpanFull(),
                                        TextInput::make('header.subtitle')
                                            ->label('Etiqueta sobre el título')
                                            ->placeholder('Estudio de artes plásticas')
                                            ->maxLength(255),
                                        TextInput::make('header.cta_label')
                                            ->label('Texto del botón principal')
                                            ->placeholder('Reserva tu plaza')
                                            ->maxLength(255),
                                        Textarea::make('header.description')
                                            ->label('Descripción')
                                            ->placeholder('Grupos reducidos, luz natural y todo el material incluido.')
                                            ->rows(3)
                                            ->columnSpanFull(),
                                        TextInput::make('header.cta_url')
                                            ->label('Enlace del botón principal')
                                            ->placeholder('#contacto')
                                            ->helperText('Usa #seccion para saltar dentro de la página.')
                                            ->requiredWith('header.cta_label')
                                            ->maxLength(255),
                                        TextInput::make('header.cta2_label')
                                            ->label('Texto del botón secundario')
                                            ->placeholder('Horarios y talleres')
                                            ->maxLength(255),
                                        TextInput::make('header.cta2_url')
                                            ->label('Enlace del botón secundario')
                                            ->placeholder('#talleres')
                                            ->requiredWith('header.cta2_label')
                                            ->maxLength(255),
                                    ]),
                            ]),

                        Tabs\Tab::make('Menú')
                            ->icon('heroicon-o-bars-3')
                            ->schema([
                                Section::make('Teléfono del menú')
                                    ->description('Se muestra en la barra de navegación, junto a los enlaces, y al pulsarlo abre tu WhatsApp.')
                                    ->schema([
                                        TextInput::make('footer.phone')
                                            ->label('Teléfono / WhatsApp')
                                            ->placeholder('665 711 759')
                                            ->helperText('Sin prefijo internacional se asume +34. Vacío = no se muestra.')
                                            ->tel()
                                            ->maxLength(30),
                                    ]),
                                Section::make('Enlaces del menú')
                                    ->description('Arrastra para ordenar. Si no hay ninguno, la web muestra Visítanos, Talleres, Galería y Manifiesto.')
                                    ->schema([
                                        Repeater::make('menu')
                                            ->label('')
                                            ->schema([
                                                Hidden::make('id'),
                                                TextInput::make('label')
                                                    ->label('Texto del enlace')
                                                    ->placeholder('Talleres')
                                                    ->required()
                                                    ->maxLength(60),
                                                TextInput::make('url')
                                                    ->label('Destino')
                                                    ->placeholder('#talleres, /contactos o https://instagram.com/exitstudio')
                                                    ->helperText('#seccion para saltar dentro de la portada, /ruta para otra página o una URL completa.')
                                                    ->required()
                                                    ->maxLength(255),
                                                Select::make('location')
                                                    ->label('Menú')
                                                    ->options(Nav::LOCATIONS)
                                                    ->default('header')
                                                    ->native(false)
                                                    ->required(),
                                                Toggle::make('open_in_new_tab')->label('Abrir en pestaña nueva'),
                                                Toggle::make('is_active')->label('Visible')->default(true),
                                            ])
                                            ->columns(2)
                                            ->itemLabel(fn (array $state) => $state['label'] ?? 'Nuevo enlace')
                                            ->collapsed()
                                            ->reorderable()
                                            ->addActionLabel('Añadir enlace')
                                            ->defaultItems(0),
                                    ]),
                            ]),

                        Tabs\Tab::make('Secciones')
                            ->icon('heroicon-o-rectangle-stack')
                            ->schema([
                                Placeholder::make('secciones_ayuda')
                                    ->hiddenLabel()
                                    ->content('Textos de cada bloque de la portada. Lo que vaya entre *asteriscos* sale en cursiva (y en rojo en los titulares). Una sección vacía no se muestra.'),

                                Section::make('El taller (visita)')
                                    ->description('Foto, textos y los 4 datos destacados. Los horarios y la dirección están en "Pie y contacto".')
                                    ->collapsible()
                                    ->columns(2)
                                    ->schema([
                                        ...$this->camposTexto('visita'),
                                        Fields::image('secciones.visita.imagen', 'secciones', 'Foto grande del taller')->columnSpanFull(),
                                        Fields::alt('secciones.visita.imagen_alt')->columnSpanFull(),
                                        Repeater::make('secciones.visita.datos')
                                            ->label('Datos destacados (se ven en 2 × 2)')
                                            ->schema([
                                                TextInput::make('valor')->label('Dato')->placeholder('2 h')->required()->maxLength(40),
                                                TextInput::make('texto')->label('Explicación')->placeholder('por clase')->required()->maxLength(80),
                                            ])
                                            ->columns(2)
                                            ->maxItems(4)
                                            ->addActionLabel('Añadir dato')
                                            ->defaultItems(0)
                                            ->columnSpanFull(),
                                    ]),

                                Section::make('Talleres')
                                    ->description('Cabecera de la sección. Los talleres se gestionan en Contenido → Talleres.')
                                    ->collapsible()
                                    ->collapsed()
                                    ->columns(2)
                                    ->schema($this->camposTexto('talleres')),

                                Section::make('Galería')
                                    ->description('Cabecera de la sección. Las colecciones se gestionan en Galería → Colecciones.')
                                    ->collapsible()
                                    ->collapsed()
                                    ->columns(2)
                                    ->schema($this->camposTexto('galeria')),

                                Section::make('Manifiesto')
                                    ->description('La frase grande y las palabras clave de debajo.')
                                    ->collapsible()
                                    ->collapsed()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('secciones.manifiesto.etiqueta')->label('Etiqueta pequeña')->maxLength(255),
                                        Textarea::make('secciones.manifiesto.titulo')->label('Frase')->rows(3)->maxLength(255)->columnSpanFull(),
                                        TagsInput::make('secciones.manifiesto.etiquetas')
                                            ->label('Palabras clave')
                                            ->placeholder('Escribe una palabra y pulsa Enter')
                                            ->columnSpanFull(),
                                    ]),

                                Section::make('Contacto')
                                    ->description('Titular y texto sobre el formulario, y el texto del botón del menú (lleva a #contacto).')
                                    ->collapsible()
                                    ->collapsed()
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('secciones.contacto.titulo')->label('Titular')->maxLength(255),
                                        TextInput::make('secciones.contacto.etiqueta')
                                            ->label('Texto del botón del menú')
                                            ->helperText('Vacío = el menú no muestra el botón.')
                                            ->maxLength(60),
                                        Textarea::make('secciones.contacto.texto')->label('Texto')->rows(3)->columnSpanFull(),
                                    ]),
                            ]),

                        Tabs\Tab::make('Pie y contacto')
                            ->icon('heroicon-o-phone')
                            ->schema([
                                Section::make('Datos del estudio')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('footer.title')
                                            ->label('Nombre')
                                            ->placeholder('ExitStudio')
                                            ->required()
                                            ->maxLength(255),
                                        TextInput::make('footer.email')
                                            ->label('Email de contacto')
                                            ->placeholder('hola@exitstudio.es')
                                            ->email()
                                            ->maxLength(255),
                                        TextInput::make('footer.address')
                                            ->label('Dirección')
                                            ->placeholder('Calle del Ave María 12, 28012 Madrid')
                                            ->maxLength(255),
                                        TextInput::make('footer.google_maps_url')
                                            ->label('Enlace de Google Maps')
                                            ->placeholder('https://maps.app.goo.gl/AbCdEf123')
                                            ->helperText('En Google Maps: Compartir → Copiar enlace.')
                                            ->url()
                                            ->columnSpanFull(),
                                        Textarea::make('footer.description')
                                            ->label('Texto breve')
                                            ->placeholder('Estudio de pintura y dibujo para adultos e infancias.')
                                            ->rows(2)
                                            ->columnSpanFull(),
                                        TextInput::make('footer.copyright')
                                            ->label('Texto legal')
                                            ->placeholder('© 2026 ExitStudio. Todos los derechos reservados.')
                                            ->maxLength(255)
                                            ->columnSpanFull(),
                                    ]),
                                Section::make('Redes sociales')
                                    ->collapsible()
                                    ->schema([
                                        Repeater::make('footer.redes')
                                            ->label('')
                                            ->schema([
                                                Select::make('red')
                                                    ->label('Red')
                                                    ->options(FooterResource::REDES)
                                                    ->placeholder('Elige la red')
                                                    ->native(false)
                                                    ->required(),
                                                TextInput::make('url')
                                                    ->label('Enlace al perfil')
                                                    ->placeholder('https://instagram.com/exitstudio')
                                                    ->url()
                                                    ->required(),
                                            ])
                                            ->columns(2)
                                            ->reorderable()
                                            ->addActionLabel('Añadir red')
                                            ->defaultItems(0),
                                    ]),
                                Section::make('Horario')
                                    ->collapsible()
                                    ->schema([
                                        Repeater::make('footer.horario')
                                            ->label('')
                                            ->schema([
                                                TextInput::make('dias')->label('Días')->placeholder('Lunes a viernes')->required(),
                                                TextInput::make('horas')->label('Horas')->placeholder('10:00–14:00 y 17:00–21:00')->required(),
                                            ])
                                            ->columns(2)
                                            ->reorderable()
                                            ->addActionLabel('Añadir franja')
                                            ->defaultItems(0),
                                    ]),
                            ]),
                    ]),
            ]);
    }

    /** @return array<int, \Filament\Forms\Components\Component> */
    private function camposTexto(string $clave): array
    {
        return [
            TextInput::make("secciones.{$clave}.etiqueta")
                ->label('Etiqueta pequeña')
                ->helperText('Texto en mayúsculas sobre el titular. Opcional.')
                ->maxLength(255),
            TextInput::make("secciones.{$clave}.titulo")
                ->label('Titular')
                ->helperText('Lo que vaya entre *asteriscos* sale en cursiva roja.')
                ->maxLength(255),
            Textarea::make("secciones.{$clave}.texto")
                ->label('Texto')
                ->rows(3)
                ->columnSpanFull(),
        ];
    }

    /** @return array<Action> */
    protected function getFormActions(): array
    {
        return [
            Action::make('save')->label('Guardar ajustes')->submit('save'),
        ];
    }

    public function save(): void
    {
        $data = $this->form->getState();

        try {
            DB::transaction(function () use ($data) {
                $header = $this->header() ?? new Header;
                $header->fill(Arr::only($data['header'], self::HEADER_FIELDS) + ['is_active' => true])->save();

                $footer = $this->footer() ?? new Footer;
                $footer->fill(Arr::only($data['footer'], self::FOOTER_FIELDS))->save();

                $this->syncMenu($data['menu'] ?? []);
                $this->guardarSecciones($data['secciones'] ?? []);
            });

            $this->mount();

            Notification::make()->success()->title('Ajustes guardados')->send();
        } catch (\Throwable $e) {
            Log::error('No se pudieron guardar los ajustes de la web', ['error' => $e->getMessage()]);

            Notification::make()
                ->danger()
                ->title('No se pudieron guardar los ajustes')
                ->body('Inténtalo de nuevo. Si se repite, revisa storage/logs/laravel.log.')
                ->send();
        }
    }

    /**
     * Deja la tabla navs igual que el repetidor: actualiza, crea y borra enlaces
     * y guarda el orden en que aparecen.
     *
     * @param  array<int|string, array<string, mixed>>  $items
     */
    private function syncMenu(array $items): void
    {
        $items = array_values($items);
        $keep = array_filter(array_column($items, 'id'));

        Nav::query()->whereNotIn('id', $keep)->delete();

        foreach ($items as $orden => $item) {
            Nav::query()->updateOrCreate(
                ['id' => $item['id'] ?? null],
                [
                    ...Arr::only($item, ['label', 'url', 'location']),
                    'open_in_new_tab' => (bool) ($item['open_in_new_tab'] ?? false),
                    'is_active' => (bool) ($item['is_active'] ?? true),
                    'orden' => $orden + 1,
                ],
            );
        }
    }

    /**
     * Guarda cada sección con contenido. Una sección sin ningún dato y sin fila
     * previa no se crea; si ya existía se actualiza para poder vaciarla.
     *
     * @param  array<string, array<string, mixed>>  $secciones
     */
    private function guardarSecciones(array $secciones): void
    {
        foreach (Seccion::CLAVES as $clave) {
            $valores = Arr::only($secciones[$clave] ?? [], self::SECCION_FIELDS);
            $seccion = Seccion::query()->where('clave', $clave)->first();

            if (! $seccion && collect($valores)->filter(fn ($v) => filled($v))->isEmpty()) {
                continue;
            }

            ($seccion ?? new Seccion(['clave' => $clave]))->fill($valores)->save();
        }
    }

    private function header(): ?Header
    {
        return Header::query()->latest('id')->first();
    }

    private function footer(): ?Footer
    {
        return Footer::current();
    }
}
