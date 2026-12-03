{{--
|--------------------------------------------------------------------------
| SECCIÓN 4 · GALERÍA (interactiva, por colecciones)
|--------------------------------------------------------------------------
| Datos:
|   - Textos de la sección: panel → Web → Ajustes de la web → Secciones → Galería.
|   - Colecciones y piezas: panel → Galería → Colecciones publicadas ($colecciones),
|     cada una con sus elementos visibles en el orden del panel.
| Estructura: cada colección es un "capítulo" separado por una línea, con su
| título y descripción a la izquierda y sus piezas en una rejilla ordenada a la derecha.
|   - Imagen: <x-picture> (AVIF/WebP en 3 tamaños, lazy). Al pulsarla se abre
|             el visor (resources/js/modules/lightbox.js): primero la variante
|             más grande y después el ORIGINAL a máxima calidad.
|   - Vídeo:  preload="none" + poster ligero; no descarga nada hasta pulsar play.
|   - PDF:    tarjeta con título y peso; se abre o descarga solo bajo demanda.
| Con varias colecciones se muestran filtros (los activa JS; sin JS se ve todo).
| Sin colecciones con elementos no se muestra la sección.
--}}
@php
    $seccion = $secciones['galeria'] ?? null;
    $colecciones = ($colecciones ?? collect())->filter(fn ($coleccion) => $coleccion->elementosVisibles->isNotEmpty())->values();
    $clave = fn ($coleccion) => $coleccion->slug ?: 'coleccion-' . $coleccion->id;
    $piezas = fn (int $n) => $n . ($n === 1 ? ' pieza' : ' piezas');
@endphp

@if ($colecciones->isNotEmpty())
    <section class="section gallery" id="galeria"
        @if ($seccion?->titulo) aria-labelledby="galeria-titulo" @else aria-label="Galería" @endif>
        <div class="container">

            @if ($seccion)
                <div class="section__header">
                    @if ($seccion->etiqueta)
                        <span class="eyebrow">{{ $seccion->etiqueta }}</span>
                    @endif
                    @if ($seccion->titulo)
                        <h2 class="section__title" id="galeria-titulo">{{ \App\Support\Texto::enfasis($seccion->titulo) }}</h2>
                    @endif
                    @if ($seccion->texto)
                        <p class="section__desc">{{ $seccion->texto }}</p>
                    @endif
                </div>
            @endif

            @if ($colecciones->count() > 1)
                {{-- Filtros por colección: se muestran solo si JS está activo --}}
                <div class="gallery__filters" role="group" aria-label="Filtrar por colección" data-gallery-filters hidden>
                    <button class="gallery__chip" type="button" data-filter="todas" aria-pressed="true">Todas</button>
                    @foreach ($colecciones as $coleccion)
                        <button class="gallery__chip" type="button" data-filter="{{ $clave($coleccion) }}"
                            aria-pressed="false">{{ $coleccion->titulo }}</button>
                    @endforeach
                </div>
            @endif

            <div class="gallery__collections" data-gallery>
                @foreach ($colecciones as $coleccion)
                    <section class="gallery__collection" data-coleccion="{{ $clave($coleccion) }}"
                        aria-labelledby="coleccion-{{ $coleccion->id }}">

                        <header class="gallery__intro">
                            <p class="gallery__meta">{{ $piezas($coleccion->elementosVisibles->count()) }}</p>
                            <h3 class="gallery__title" id="coleccion-{{ $coleccion->id }}">{{ $coleccion->titulo }}</h3>
                            @if ($coleccion->descripcion)
                                <p class="gallery__text">{{ $coleccion->descripcion }}</p>
                            @endif
                        </header>

                        <div class="gallery__grid">
                            @foreach ($coleccion->elementosVisibles as $elemento)
                                @switch($elemento->tipo)
                                    @case(\App\Enums\TipoMedia::Video)
                                        <figure class="gallery__item gallery__item--video">
                                            <video class="gallery__video" controls playsinline preload="none"
                                                poster="{{ \App\Support\Media::posterUrl($elemento->video_poster, $elemento->video_poster_variants) }}"
                                                @if ($elemento->alt_text) aria-label="{{ $elemento->alt_text }}" @endif>
                                                <source src="{{ \App\Support\Media::url($elemento->video) }}"
                                                    type="{{ str_ends_with((string) $elemento->video, '.webm') ? 'video/webm' : 'video/mp4' }}">
                                            </video>
                                            @if ($elemento->title)
                                                <figcaption class="gallery__caption">{{ $elemento->title }}</figcaption>
                                            @endif
                                        </figure>
                                    @break

                                    @case(\App\Enums\TipoMedia::Pdf)
                                        <article class="gallery__item gallery__pdf">
                                            <span class="gallery__pdf-badge" aria-hidden="true">PDF</span>
                                            <h4 class="gallery__pdf-title">{{ $elemento->title }}</h4>
                                            @if ($elemento->description)
                                                <p class="gallery__pdf-desc">{{ $elemento->description }}</p>
                                            @endif
                                            @if ($elemento->pdf_size)
                                                <p class="gallery__pdf-size">{{ \App\Support\Media::size($elemento->pdf_size) }}</p>
                                            @endif
                                            <div class="gallery__pdf-actions">
                                                <a class="btn btn--outline" href="{{ \App\Support\Media::url($elemento->pdf) }}"
                                                    target="_blank" rel="noopener">Ver PDF</a>
                                                <a class="gallery__pdf-download" href="{{ \App\Support\Media::url($elemento->pdf) }}"
                                                    download>Descargar</a>
                                            </div>
                                        </article>
                                    @break

                                    @default
                                        @php($descripcion = $elemento->alt_text ?: $elemento->title)
                                        <figure class="gallery__item">
                                            <a class="gallery__link photo" href="{{ \App\Support\Media::url($elemento->image) }}" data-lightbox
                                                data-preview="{{ \App\Support\Media::largeUrl($elemento->image, $elemento->image_variants) }}"
                                                data-caption="{{ $elemento->title ?: $elemento->alt_text }}"
                                                aria-label="Ampliar imagen{{ $descripcion ? ': ' . $descripcion : '' }}">
                                                <x-picture :src="$elemento->image" :variants="$elemento->image_variants"
                                                    :alt="$elemento->alt_text ?? ''"
                                                    sizes="(min-width: 960px) 25vw, (min-width: 480px) 45vw, 100vw" />
                                                <span class="gallery__zoom" aria-hidden="true"></span>
                                            </a>
                                            @if ($elemento->title)
                                                <figcaption class="gallery__caption">{{ $elemento->title }}</figcaption>
                                            @endif
                                        </figure>
                                @endswitch
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>

        </div>
    </section>
@endif
