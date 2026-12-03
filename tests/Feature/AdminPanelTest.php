<?php

namespace Tests\Feature;

use App\Enums\EstadoContacto;
use App\Filament\Pages\AjustesSeo;
use App\Filament\Pages\AjustesWeb;
use App\Filament\Pages\Mediateca;
use App\Filament\Pages\Seo;
use App\Filament\Pages\TarjetaPromocional;
use App\Filament\Resources;
use App\Filament\Resources\GaleriaColeccionResource\Pages\EditGaleriaColeccion;
use App\Filament\Resources\GaleriaColeccionResource\RelationManagers\ElementosRelationManager;
use App\Models\Contacto\ContactMessage;
use App\Models\Promocion;
use App\Models\Seccion;
use App\Models\Servicios\Taller;
use App\Models\CMSPaginas\Footer;
use App\Models\CMSPaginas\Header;
use App\Models\CMSPaginas\Nav;
use App\Models\Galerias\Galeria;
use App\Models\Galerias\GaleriaColeccion;
use App\Models\SEO\SeoPage;
use App\Models\SEO\SeoSetting;
use App\Models\User;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Actions\DeleteAction;
use Filament\Tables\Actions\EditAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Comprueba el panel Filament: acceso, que cada pantalla carga,
 * la subida/optimización de imágenes de la galería y los ajustes SEO.
 */
class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['is_admin' => true])->save();

        return $user;
    }

    public function test_un_usuario_normal_no_entra_al_panel(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(Resources\TallerResource::getUrl())
            ->assertForbidden();
    }

    public function test_todas_las_pantallas_cargan(): void
    {
        $this->actingAs($this->admin());

        $resources = [
            Resources\TallerResource::class,
            Resources\ActividadResource::class,
            Resources\ArticuloResource::class,
            Resources\GaleriaColeccionResource::class,
            Resources\HeaderResource::class,
            Resources\FooterResource::class,
            Resources\NavResource::class,
            Resources\SeoPageResource::class,
            Resources\ContactMessageResource::class,
        ];

        foreach ($resources as $resource) {
            $this->get($resource::getUrl('index'))->assertOk();

            if ($resource::hasPage('create')) {
                $this->get($resource::getUrl('create'))->assertOk();
            }
        }

        $coleccion = GaleriaColeccion::create(['titulo' => 'Óleo 2026']);
        $this->get(Resources\GaleriaColeccionResource::getUrl('edit', ['record' => $coleccion]))->assertOk();
        $this->get(AjustesSeo::getUrl())->assertOk();
    }

    public function test_subir_imagen_a_una_coleccion_genera_variantes(): void
    {
        Storage::fake(config('media.disk'));
        $this->actingAs($this->admin());

        $coleccion = GaleriaColeccion::create(['titulo' => 'Óleo 2026']);

        Livewire::test(ElementosRelationManager::class, [
            'ownerRecord' => $coleccion,
            'pageClass' => EditGaleriaColeccion::class,
        ])
            ->callTableAction(CreateAction::class, data: [
                'tipo' => 'imagen',
                'alt_text' => 'Bodegón con granadas',
                'image' => UploadedFile::fake()->image('bodegon.jpg', 2000, 1200),
            ])
            ->assertHasNoTableActionErrors();

        $elemento = Galeria::sole();

        $this->assertSame(1, $elemento->orden);
        $this->assertCount(3, $elemento->image_variants['sources']['webp']);
        Storage::disk(config('media.disk'))->assertExists($elemento->image_variants['sources']['webp'][0]['path']);
    }

    public function test_editar_y_borrar_un_elemento_de_la_coleccion_limpia_sus_archivos(): void
    {
        Storage::fake(config('media.disk'));
        $this->actingAs($this->admin());

        $coleccion = GaleriaColeccion::create(['titulo' => 'Óleo 2026']);
        $disco = Storage::disk(config('media.disk'));
        $disco->put('galeria/foto.jpg', UploadedFile::fake()->image('foto.jpg', 2000, 1200)->getContent());

        $elemento = Galeria::create(['coleccion_id' => $coleccion->id, 'tipo' => 'imagen', 'image' => 'galeria/foto.jpg', 'alt_text' => 'Foto']);
        $variante = $elemento->image_variants['sources']['webp'][0]['path'];
        $disco->assertExists('galeria/foto.jpg');
        $disco->assertExists($variante);

        $this->get(Resources\GaleriaColeccionResource::getUrl('edit', ['record' => $coleccion]))->assertOk();

        Livewire::test(ElementosRelationManager::class, ['ownerRecord' => $coleccion, 'pageClass' => EditGaleriaColeccion::class])
            ->callTableAction(EditAction::class, $elemento, data: ['alt_text' => 'Foto editada'])
            ->assertHasNoTableActionErrors()
            ->callTableAction(DeleteAction::class, $elemento);

        $this->assertDatabaseCount('galerias', 0);
        $disco->assertMissing('galeria/foto.jpg');
        $disco->assertMissing($variante);
    }

    public function test_la_mediateca_muestra_las_imagenes_subidas(): void
    {
        Storage::fake(config('media.disk'));
        $this->actingAs($this->admin());

        $disco = Storage::disk(config('media.disk'));
        $disco->put('galeria/foto.jpg', UploadedFile::fake()->image('foto.jpg', 2000, 1200)->getContent());
        $coleccion = GaleriaColeccion::create(['titulo' => 'Óleo 2026']);
        Galeria::create(['coleccion_id' => $coleccion->id, 'tipo' => 'imagen', 'image' => 'galeria/foto.jpg', 'title' => 'Bodegón visible']);

        $this->get(Mediateca::getUrl())
            ->assertOk()
            ->assertSee('Bodegón visible')
            ->assertSee('WEBP ×3');
    }

    public function test_ajustes_de_la_web_guardan_marca_portada_menu_y_pie(): void
    {
        Storage::fake(config('media.disk'));
        $this->actingAs($this->admin());
        $this->get(AjustesWeb::getUrl())->assertOk();

        Livewire::test(AjustesWeb::class)
            ->fillForm([
                'header.title' => 'Pinta *sin miedo*',
                'header.logo' => UploadedFile::fake()->image('logo.png', 200, 80),
                'header.favicon' => UploadedFile::fake()->image('fav.png', 64, 64),
                'footer.title' => 'ExitStudio',
                'footer.phone' => '665 711 759',
                'secciones.manifiesto.titulo' => 'Frase *grande* del estudio',
                'secciones.manifiesto.etiquetas' => ['Pintura sin miedo'],
                'menu' => [['label' => 'Talleres', 'url' => '#talleres', 'location' => 'header', 'is_active' => true]],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Frase *grande* del estudio', Seccion::where('clave', 'manifiesto')->value('titulo'));
        $this->assertSame(1, Seccion::count());

        $header = Header::sole();
        $this->assertSame('Pinta *sin miedo*', $header->title);
        $this->assertNotNull($header->logo);
        $this->assertNotNull($header->favicon);
        $this->assertSame('665 711 759', Footer::sole()->phone);
        $this->assertSame(['Talleres'], Nav::pluck('label')->all());

        $this->get('/')
            ->assertSee('<em>sin miedo</em>', false)
            ->assertSee('wa.me/34665711759', false)
            ->assertSee('<em>grande</em>', false)
            ->assertSee('navbar__logo', false)
            ->assertSee(Storage::disk(config('media.disk'))->url($header->favicon), false);

        // Quitar un enlace del repetidor lo borra de la tabla.
        Livewire::test(AjustesWeb::class)->fillForm(['menu' => []])->call('save');
        $this->assertDatabaseCount('navs', 0);
    }

    public function test_las_redes_sociales_se_guardan_sin_https_y_salen_en_el_pie(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(AjustesWeb::class)
            ->fillForm([
                'header.title' => 'Portada',
                'footer.title' => 'ExitStudio',
                'footer.redes' => [['red' => 'instagram', 'url' => 'instagram.com/exitstudio']],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('https://instagram.com/exitstudio', Footer::sole()->redes[0]['url']);

        $this->get('/')->assertSee('href="https://instagram.com/exitstudio"', false);

        Livewire::test(AjustesWeb::class)
            ->fillForm(['footer.redes' => [['red' => 'instagram', 'url' => 'no es un enlace']]])
            ->call('save')
            ->assertHasFormErrors(['footer.redes.0.url']);
    }

    public function test_la_pagina_seo_edita_el_arbol_completo(): void
    {
        $this->actingAs($this->admin());

        Header::create(['title' => 'Portada']);
        Footer::create(['title' => 'ExitStudio']);
        $coleccion = GaleriaColeccion::create(['titulo' => 'Óleo 2026']);
        $foto = Galeria::create(['coleccion_id' => $coleccion->id, 'tipo' => 'imagen', 'image' => 'galeria/foto.jpg', 'alt_text' => 'Antes']);

        $this->get(Seo::getUrl())->assertOk()->assertSee('Óleo 2026');

        Livewire::test(Seo::class)
            ->fillForm([
                'global.site_name' => 'ExitStudio',
                'global.default_title' => 'Estudio de pintura',
                'header.seo_title' => 'SEO cabecera',
                'footer.seo_description' => 'SEO pie',
                'paginas.galeria.meta_title' => 'Galería de obras',
                "colecciones.{$coleccion->id}.seo_title" => 'Colección óleo',
                "fotos.{$foto->id}.alt_text" => 'Bodegón al óleo',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Estudio de pintura', SeoSetting::current()->default_title);
        $this->assertSame('SEO cabecera', Header::sole()->seo_title);
        $this->assertSame('SEO pie', Footer::sole()->seo_description);
        $this->assertSame('Galería de obras', SeoPage::forKey('galeria')->meta_title);
        $this->assertNull(SeoPage::forKey('home'));
        $this->assertSame('Colección óleo', $coleccion->fresh()->seo_title);
        $this->assertSame('Bodegón al óleo', $foto->fresh()->alt_text);

        // El SEO de la cabecera es el respaldo de la portada.
        $this->get('/')->assertSee('<title>SEO cabecera', false);
        Header::query()->update(['seo_title' => 'Título de portada']);
        $this->get('/')->assertSee('Título de portada', false);
    }

    public function test_el_editor_de_tarjetas_prepara_el_qr_y_guarda_la_composicion(): void
    {
        $this->actingAs($this->admin());

        $taller = Taller::create(['title' => 'Óleo para principiantes', 'publico' => 'adultos', 'status' => 'publicado', 'price' => 25, 'plazas' => 8]);

        // El botón "Crear tarjeta" aparece en el listado y la pantalla carga.
        $this->get(Resources\TallerResource::getUrl('index'))->assertOk()->assertSee('Crear tarjeta');
        $this->get(TarjetaPromocional::urlPara($taller))
            ->assertOk()
            ->assertSee('Ten en cuenta')
            ->assertSee('Óleo para principiantes')
            ->assertSee('utm_campaign=' . $taller->slug, false);

        Livewire::test(TarjetaPromocional::class, ['tipo' => 'taller', 'registro' => $taller->id])
            ->call('guardar', ['formato' => 'a5', 'plantilla' => 'dividida', 'textos' => ['titulo' => 'Pinta *sin miedo*'], 'colores' => ['bg' => '#0211E5'], 'intruso' => 'x']);

        $promocion = Promocion::sole();
        $this->assertSame('dividida', $promocion->estado['plantilla']);
        $this->assertSame('#0211E5', $promocion->estado['colores']['bg']);
        $this->assertArrayNotHasKey('intruso', $promocion->estado);

        $this->get(TarjetaPromocional::urlPara($taller))->assertSee('Pinta *sin miedo*', false);
        $this->get(route('filament.admin.pages.tarjeta-promocional', ['tipo' => 'otro', 'registro' => 1]))->assertNotFound();
    }

    public function test_ajustes_seo_validan_el_id_de_google_ads(): void
    {
        $this->actingAs($this->admin());

        $base = ['site_name' => 'ExitStudio', 'title_separator' => '·', 'robots' => 'index, follow', 'google_ads_enabled' => true];

        Livewire::test(AjustesSeo::class)
            ->fillForm($base + ['google_ads_conversion_id' => 'UA-123'])
            ->call('save')
            ->assertHasFormErrors(['google_ads_conversion_id' => 'regex']);

        Livewire::test(AjustesSeo::class)
            ->fillForm($base + [
                'google_ads_conversion_id' => 'AW-123456789',
                'google_ads_conversion_labels' => [['evento' => 'contacto_enviado', 'label' => 'AbC-D_efG123']],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('AW-123456789/AbC-D_efG123', SeoSetting::current()->conversionSendTo('contacto_enviado'));
    }

    public function test_abrir_un_mensaje_lo_marca_como_leido(): void
    {
        $this->actingAs($this->admin());

        $mensaje = ContactMessage::create(['name' => 'Ana', 'email' => 'ana@example.com', 'message' => 'Hola']);

        $this->get(Resources\ContactMessageResource::getUrl('view', ['record' => $mensaje]))->assertOk();

        $this->assertSame(EstadoContacto::Leido, $mensaje->fresh()->status);
    }
}
