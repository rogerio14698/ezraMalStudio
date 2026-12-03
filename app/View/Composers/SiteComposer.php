<?php

namespace App\View\Composers;

use App\Filament\Resources\FooterResource;
use App\Models\CMSPaginas\Footer;
use App\Models\CMSPaginas\Header;
use App\Models\CMSPaginas\Nav;
use App\Models\SEO\SeoPage;
use App\Models\SEO\SeoSetting;
use App\Support\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

/**
 * Datos globales del layout público (app.blade.php):
 *  - $estudio:  nombre, email y redes (panel → Pie de página).
 *  - $menu:     enlaces del menú principal (panel → Menús).
 *  - $meta:     título, descripción, robots, canonical y Open Graph.
 *  - $tracking: IDs de Google Ads/Analytics ya validados y scripts personalizados.
 *
 * Cada vista indica qué "SEO por página" usar pasando $seoKey (p. ej. 'home').
 * Si la base de datos falla, se usan valores por defecto y la web sigue funcionando.
 */
class SiteComposer
{
    private const MENU_DEMO = [
        ['texto' => 'Visítanos', 'href' => '#visita', 'nueva' => false],
        ['texto' => 'Talleres', 'href' => '#talleres', 'nueva' => false],
        ['texto' => 'Galería', 'href' => '#galeria', 'nueva' => false],
        ['texto' => 'Manifiesto', 'href' => '#manifiesto', 'nueva' => false],
    ];

    public function compose(View $view): void
    {
        try {
            $seo = SeoSetting::current();
            $footer = Footer::current();
            $header = Header::current();
            $pagina = SeoPage::forKey($view->getData()['seoKey'] ?? 'home');
            $menu = Nav::query()->menu('header')->get();
        } catch (\Throwable $e) {
            Log::error('No se pudieron cargar los datos globales del layout', ['error' => $e->getMessage()]);
            $seo = new SeoSetting(['site_name' => config('app.name')]);
            $footer = $header = $pagina = null;
            $menu = collect();
        }

        // SEO de la cabecera/pie como respaldo del SEO de la portada/contacto.
        $respaldo = match ($view->getData()['seoKey'] ?? 'home') {
            'home' => $header,
            'contacto' => $footer,
            default => null,
        };

        $view->with([
            'estudio' => $this->estudio($footer, $header),
            'menu' => $menu->isEmpty() ? self::MENU_DEMO : $menu->map(fn (Nav $nav) => [
                'texto' => $nav->label,
                'href' => $nav->url,
                'nueva' => $nav->open_in_new_tab,
            ])->all(),
            'meta' => $this->meta($seo, $pagina, $respaldo),
            'tracking' => [
                'ads_id' => $seo->googleAdsConversionId(),
                'ga_id' => $seo->googleAnalyticsId(),
                'conversion' => session('contacto_ok') ? $seo->conversionSendTo('contacto_enviado') : null,
                'verification' => $seo->google_site_verification,
                'head' => $seo->head_scripts,
                'body' => $seo->body_scripts,
            ],
        ]);
    }

    private function estudio(?Footer $footer, ?Header $header = null): array
    {
        $redes = collect($footer?->redes ?? [])
            ->filter(fn ($red) => filled($red['url'] ?? null))
            ->map(fn ($red) => [
                'nombre' => FooterResource::REDES[$red['red'] ?? ''] ?? ucfirst((string) ($red['red'] ?? 'Red')),
                'url' => $red['url'],
            ])
            ->values()
            ->all();

        return [
            'nombre' => $footer?->title ?: config('app.name'),
            'lema' => $footer?->description ?: 'Taller de arte y creación',
            'email' => $footer?->email ?: config('mail.from.address'),
            'telefono' => $footer?->phone,
            'whatsapp' => $this->whatsapp($footer?->phone),
            'logo' => Media::url($header?->logo),
            'favicon' => Media::url($header?->favicon),
            'copyright' => $footer?->copyright,
            'redes' => $redes ?: [
                ['nombre' => 'Instagram', 'url' => '#'],
                ['nombre' => 'TikTok', 'url' => '#'],
            ],
        ];
    }

    /**
     * Enlace directo a WhatsApp (wa.me) a partir del teléfono del pie de página.
     * Sin prefijo internacional se asume España (+34).
     */
    private function whatsapp(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        $digits = preg_replace('/^00/', '', $digits);

        if ($digits === '') {
            return null;
        }

        if (strlen($digits) === 9) {
            $digits = '34'.$digits;
        }

        return 'https://wa.me/'.$digits.'?text='.rawurlencode('Hola, me gustaría información sobre las clases.');
    }

    private function meta(SeoSetting $seo, ?SeoPage $pagina, ?Model $respaldo = null): array
    {
        return [
            'title' => $seo->fullTitle($pagina?->meta_title ?: $respaldo?->seo_title),
            'description' => $pagina?->meta_description ?: $respaldo?->seo_description ?: $seo->default_description
                ?: 'Estudio de artes plásticas: óleo, acuarela, acrílico y técnica mixta para adultos e infancias.',
            'keywords' => $pagina?->meta_keywords ?: $seo->default_keywords,
            'robots' => $pagina && ! $pagina->is_indexable ? 'noindex, follow' : ($seo->robots ?: 'index, follow'),
            'canonical' => $pagina?->canonical_url ?: url()->current(),
            'og_image' => Media::url($pagina?->og_image ?: $seo->default_og_image) ?? asset('images/og.jpg'),
        ];
    }
}
