<?php

namespace Tests\Feature;

use App\Mail\NuevoMensajeContacto;
use App\Models\Contacto\ContactMessage;
use App\Models\CMSPaginas\Footer;
use App\Models\Galerias\Galeria;
use App\Models\Galerias\GaleriaColeccion;
use App\Models\SEO\SeoSetting;
use App\Models\Servicios\Taller;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Database\Seeders\FooterSeeder;
use Database\Seeders\GaleriaSeeder;
use Database\Seeders\HeaderSeeder;
use Database\Seeders\NavSeeder;
use Database\Seeders\SeccionSeeder;
use Database\Seeders\TallerSeeder;
use Tests\TestCase;

/**
 * Web pública: portada con contenido del panel, SEO/Google Ads y formulario de contacto.
 */
class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    private function contacto(array $cambios = []): array
    {
        return array_merge([
            'name' => 'Lucía García',
            'email' => 'lucia@example.com',
            'phone' => '+34 600 123 456',
            'subject' => 'Clase de prueba',
            'message' => 'Me gustaría probar una clase de acuarela.',
            'privacy' => '1',
            'website' => '',
            '_ts' => Crypt::encryptString((string) now()->subSeconds(10)->timestamp),
        ], $cambios);
    }

    public function test_la_portada_no_muestra_contenido_estatico_si_el_panel_esta_vacio(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('contacto-website', false)
            ->assertDontSee('Óleo y veladuras')
            ->assertDontSee('El color no entiende de normas')
            ->assertDontSee('id="galeria"', false)
            ->assertDontSee('id="talleres"', false);
    }

    public function test_los_seeders_cargan_toda_la_portada_con_la_imagen_de_muestra(): void
    {
        Storage::fake(config('media.disk'));
        config(['media.avif' => false]);

        $this->seed([
            HeaderSeeder::class,
            FooterSeeder::class,
            NavSeeder::class,
            SeccionSeeder::class,
            TallerSeeder::class,
            GaleriaSeeder::class,
        ]);

        $disco = Storage::disk(config('media.disk'));
        $galeria = Galeria::query()->first();

        // La imagen de muestra se copia al disco de medios y se generan sus versiones.
        $disco->assertExists($galeria->image);
        $this->assertNotEmpty($galeria->image_variants['sources']['webp']);
        $this->assertSame(6, Galeria::count());
        $this->assertSame(6, Taller::count());

        $this->get('/')
            ->assertOk()
            ->assertSee('<em>solo de expresión.</em>', false)
            ->assertSee('Óleo y veladuras')
            ->assertSee('Obra reciente')
            ->assertSee('2 h')
            ->assertSee('Martes a viernes')
            ->assertSee('<em>y el juego, una herramienta.</em>', false)
            ->assertSee('wa.me/34666666666', false)
            ->assertSee('data-lightbox', false);
    }

    public function test_la_ficha_publica_de_un_taller_solo_existe_si_esta_publicado(): void
    {
        $taller = Taller::create(['title' => 'Óleo para principiantes', 'publico' => 'adultos', 'status' => 'publicado', 'summary' => 'Resumen del taller', 'price' => 25, 'plazas' => 8]);

        $this->get(route('talleres.show', $taller->slug))
            ->assertOk()
            ->assertSee('Óleo para principiantes')
            ->assertSee('Resumen del taller')
            ->assertSee('25 €')
            ->assertSee('value="Información: Óleo para principiantes"', false); // el formulario se abre con el asunto
    }

    public function test_un_taller_en_borrador_o_inexistente_da_404(): void
    {
        $borrador = Taller::create(['title' => 'Taller oculto', 'publico' => 'adultos', 'status' => 'borrador']);

        $this->get(route('talleres.show', $borrador->slug))->assertNotFound();
        $this->get(route('actividades.show', 'no-existe'))->assertNotFound();
    }

    public function test_la_portada_muestra_talleres_y_galeria_del_panel(): void
    {
        Taller::create(['title' => 'Taller de prueba al óleo', 'publico' => 'adultos', 'status' => 'publicado']);
        Taller::create(['title' => 'Taller en borrador', 'publico' => 'adultos', 'status' => 'borrador']);

        $coleccion = GaleriaColeccion::create(['titulo' => 'Óleo 2026', 'estado' => 'publicado']);
        Galeria::create(['coleccion_id' => $coleccion->id, 'tipo' => 'pdf', 'title' => 'Programa 2027', 'pdf' => 'galeria/pdf/programa.pdf']);
        Galeria::create(['coleccion_id' => $coleccion->id, 'tipo' => 'video', 'title' => 'Proceso', 'video' => 'galeria/videos/proceso.mp4']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Taller de prueba al óleo')
            ->assertDontSee('Taller en borrador')
            ->assertDontSee('Óleo y veladuras')
            ->assertSee('Programa 2027')
            ->assertSee('preload="none"', false);
    }

    public function test_la_galeria_abre_las_imagenes_en_el_visor_con_su_original(): void
    {
        Storage::fake(config('media.disk'));
        $disco = Storage::disk(config('media.disk'));
        $disco->put('galeria/foto.jpg', UploadedFile::fake()->image('foto.jpg', 2000, 1200)->getContent());

        $coleccion = GaleriaColeccion::create(['titulo' => 'Óleo 2026', 'estado' => 'publicado']);
        $elemento = Galeria::create(['coleccion_id' => $coleccion->id, 'tipo' => 'imagen', 'image' => 'galeria/foto.jpg', 'alt_text' => 'Bodegón']);

        $original = $disco->url('galeria/foto.jpg');
        $grande = $disco->url($elemento->image_variants['sources']['webp'][2]['path']);

        $this->get('/')
            ->assertOk()
            ->assertSee('href="' . $original . '"', false)
            ->assertSee('data-lightbox', false)
            ->assertSee('data-preview="' . $grande . '"', false);
    }

    public function test_el_menu_enlaza_directo_a_whatsapp_con_el_telefono_del_pie(): void
    {
        $this->get('/')->assertDontSee('wa.me', false);

        Footer::create(['title' => 'ExitStudio', 'phone' => '600 12 34 56']);

        $this->get('/')->assertSee('https://wa.me/34600123456?text=', false);

        Footer::query()->update(['phone' => '+44 7700 900123']);

        $this->get('/')->assertSee('https://wa.me/447700900123?text=', false);
    }

    public function test_el_layout_inyecta_seo_y_google_ads_validados(): void
    {
        SeoSetting::create([
            'site_name' => 'ExitStudio',
            'default_title' => 'Estudio de pintura',
            'google_ads_enabled' => true,
            'google_ads_conversion_id' => 'AW-123456789',
            'google_ads_conversion_labels' => [['evento' => 'contacto_enviado', 'label' => 'AbC-D_efG123']],
            'google_analytics_id' => 'G-ABC1234',
        ]);

        $this->get('/')
            ->assertSee('<title>Estudio de pintura · ExitStudio</title>', false)
            ->assertSee('googletagmanager.com/gtag/js?id=G-ABC1234', false)
            ->assertDontSee('AW-123456789\/AbC-D_efG123', false);

        // Tras enviar el formulario se dispara la conversión.
        $this->withSession(['contacto_ok' => 'ok'])->get('/')->assertSee('AW-123456789\/AbC-D_efG123', false);
    }

    public function test_un_mensaje_valido_se_guarda_y_avisa_por_email(): void
    {
        Mail::fake();
        config(['contacto.mail_to' => 'hola@exitstudio.es']);

        $this->from('/')->post('/contactos', $this->contacto())
            ->assertRedirectContains('#contacto')
            ->assertSessionHas('contacto_ok');

        $mensaje = ContactMessage::sole();
        $this->assertSame('lucia@example.com', $mensaje->email);
        $this->assertNotNull($mensaje->ip_address);
        Mail::assertSent(NuevoMensajeContacto::class);
    }

    public function test_el_antispam_rechaza_bots(): void
    {
        $this->from('/')->post('/contactos', $this->contacto(['website' => 'http://spam.example']))
            ->assertSessionHasErrorsIn('contacto', 'website');

        $this->from('/')->post('/contactos', $this->contacto(['_ts' => Crypt::encryptString((string) now()->timestamp)]))
            ->assertSessionHasErrorsIn('contacto', 'message');

        $this->from('/')->post('/contactos', $this->contacto(['_ts' => 'manipulado']))
            ->assertSessionHasErrorsIn('contacto', 'message');

        $this->assertSame(0, ContactMessage::count());
    }

    public function test_limita_los_envios_por_ip(): void
    {
        config(['contacto.max_por_minuto' => 2]);

        $this->from('/')->post('/contactos', $this->contacto());
        $this->from('/')->post('/contactos', $this->contacto());
        $this->from('/')->post('/contactos', $this->contacto())->assertSessionHas('contacto_error');

        $this->assertSame(2, ContactMessage::count());
    }
}
