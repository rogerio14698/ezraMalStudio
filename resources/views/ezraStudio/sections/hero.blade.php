{{--
|--------------------------------------------------------------------------
| SECCIÓN 1 · HERO (portada)
|--------------------------------------------------------------------------
| Datos: panel → Web → Ajustes de la web → Portada ($header). Sin cabecera
| guardada no se muestra. Lo que vaya entre *asteriscos* sale en cursiva roja.
| La entrada animada al cargar la da el atributo data-enter (ver _hero.scss).
| Los textos de partida los carga database/seeders/HeaderSeeder.php.
--}}
@if ($header ?? null)
    <section class="hero" id="inicio" aria-labelledby="hero-titulo">
        <div class="container">

            <div class="hero__content" data-enter>
                @if ($header->subtitle)
                    <span class="eyebrow">{{ $header->subtitle }}</span>
                @endif
                <h1 class="hero__title" id="hero-titulo">{{ \App\Support\Texto::enfasis($header->title) }}</h1>
                @if ($header->description)
                    <p class="hero__subtitle">{{ $header->description }}</p>
                @endif

                @if (($header->cta_label && $header->cta_url) || ($header->cta2_label && $header->cta2_url))
                    <div class="hero__actions">
                        @if ($header->cta_label && $header->cta_url)
                            <a href="{{ $header->cta_url }}" class="btn btn--primary">{{ $header->cta_label }}</a>
                        @endif
                        @if ($header->cta2_label && $header->cta2_url)
                            <a href="{{ $header->cta2_url }}" class="btn btn--outline">{{ $header->cta2_label }}</a>
                        @endif
                    </div>
                @endif
            </div>

        </div>
    </section>
@endif
