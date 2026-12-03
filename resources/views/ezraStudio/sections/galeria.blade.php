{{--
|--------------------------------------------------------------------------
| SECCIÓN 4 · GALERÍA (interactiva)
|--------------------------------------------------------------------------
| Datos: panel → Galería → Colecciones publicadas ($colecciones), cada una
| con sus elementos visibles en el orden del panel.
|   - Imagen: <x-picture> (AVIF/WebP en 3 tamaños, lazy). Al pulsarla se abre
|             el visor (resources/js/modules/lightbox.js): primero la variante
|             más grande y después el ORIGINAL a máxima calidad.
|   - Vídeo:  preload="none" + poster ligero; no descarga nada hasta pulsar play.
|   - PDF:    tarjeta con título y peso; se abre o descarga solo bajo demanda.
| Con varias colecciones se muestran filtros (los activa JS; sin JS se ve todo).
| Mientras no haya colecciones, se muestra la rejilla de ejemplo ($demo).
--}}
@php
    $demo = [
        ['src' => 'https://images.unsplash.com/photo-1578301978693-85fa9c0320b9?auto=format&fit=crop&w=1600&q=80', 'alt' => 'Paisaje de bosque pintado al óleo'],
        ['src' => 'https://images.unsplash.com/photo-1579783902614-a3fb3927b6a5?auto=format&fit=crop&w=1200&q=80', 'alt' => 'Bodegón de flores al óleo'],
        ['src' => 'https://images.unsplash.com/photo-1456086272160-b28b0645b729?auto=format&fit=crop&w=1200&q=80', 'alt' => 'Botes de pintura abiertos en la mesa del taller'],
        ['src' => 'https://images.unsplash.com/photo-1541961017774-22349e4a1262?auto=format&fit=crop&w=1200&q=80', 'alt' => 'Composición abstracta de manchas de color'],
        ['src' => 'https://images.unsplash.com/photo-1580136579312-94651dfd596d?auto=format&fit=crop&w=1200&q=80', 'alt' => 'Pintura al óleo de una escena de batalla'],
        ['src' => 'https://images.unsplash.com/photo-1515405295579-ba7b45403062?auto=format&fit=crop&w=1200&q=80', 'alt' => 'Pinceladas azules y blancas sobre lienzo'],
        ['src' => 'https://images.unsplash.com/photo-1452802447250-470a88ac82bc?auto=format&fit=crop&w=1600&q=80', 'alt' => 'Mezclas de color en un cuenco durante una clase'],
    ];

    $colecciones = ($colecciones ?? collect())->filter(fn ($coleccion) => $coleccion->elementosVisibles->isNotEmpty())->values();
    $clave = fn ($coleccion) => $coleccion->slug ?: 'coleccion-' . $coleccion->id;
@endphp

<section class="section gallery" id="galeria" aria-labelledby="galeria-titulo">
    <div class="container">

        <div class="section__header">
            <span class="eyebrow">Galería</span>
            <h2 class="section__title" id="galeria-titulo">Obra del estudio <em>y del taller</em></h2>
            <p class="section__desc">Trabajos del alumnado y sesiones en el taller. Pulsa una imagen para verla en grande.</p>
        </div>

        @if ($colecciones->count() > 1)
            {{-- Filtros por colección: se muestran solo si JS está activo --}}
            <div class="gallery__filters" role="group" aria-label="Filtrar por colección" data-gallery-filters hidden>
                <button class="gallery__chip" type="button" data-filter="todas" aria-pressed="true">Todas</button>
                @foreach ($colecciones as $coleccion)
                    <button class="gallery__chip" type="button" data-filter="{{ $clave($coleccion) }}"
                        data-desc="{{ $coleccion->descripcion }}" aria-pressed="false">{{ $coleccion->titulo }}</button>
                @endforeach
            </div>
            <p class="gallery__desc" data-gallery-desc aria-live="polite" hidden></p>
        @elseif ($colecciones->count() === 1 && $colecciones->first()->descripcion)
            <p class="gallery__desc">{{ $colecciones->first()->descripcion }}</p>
        @endif

        <div class="gallery__grid" data-gallery>
            @forelse ($colecciones as $coleccion)
                @foreach ($coleccion->elementosVisibles as $elemento)
                    @switch($elemento->tipo)
                        @case(\App\Enums\TipoMedia::Video)
                            <figure class="gallery__item gallery__item--video" data-coleccion="{{ $clave($coleccion) }}">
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
                            <article class="gallery__item gallery__pdf" data-coleccion="{{ $clave($coleccion) }}">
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
                            <figure class="gallery__item" data-coleccion="{{ $clave($coleccion) }}">
                                <a class="gallery__link photo" href="{{ \App\Support\Media::url($elemento->image) }}" data-lightbox
                                    data-preview="{{ \App\Support\Media::largeUrl($elemento->image, $elemento->image_variants) }}"
                                    data-caption="{{ $elemento->title ?: $elemento->alt_text }}"
                                    aria-label="Ampliar imagen{{ $descripcion ? ': ' . $descripcion : '' }}">
                                    <x-picture :src="$elemento->image" :variants="$elemento->image_variants"
                                        :alt="$elemento->alt_text ?? ''"
                                        sizes="(min-width: 960px) 33vw, (min-width: 640px) 50vw, 100vw" />
                                    <span class="gallery__zoom" aria-hidden="true"></span>
                                </a>
                                @if ($elemento->title)
                                    <figcaption class="gallery__caption">{{ $elemento->title }}</figcaption>
                                @endif
                            </figure>
                    @endswitch
                @endforeach
            @empty
                {{-- Rejilla de ejemplo mientras el panel esté vacío --}}
                @foreach ($demo as $foto)
                    <figure class="gallery__item" data-coleccion="demo">
                        <a class="gallery__link photo" href="{{ $foto['src'] }}" data-lightbox data-preview="{{ $foto['src'] }}"
                            data-caption="{{ $foto['alt'] }}" aria-label="Ampliar imagen: {{ $foto['alt'] }}">
                            <img src="{{ $foto['src'] }}" alt="{{ $foto['alt'] }}" loading="lazy" decoding="async">
                            <span class="gallery__zoom" aria-hidden="true"></span>
                        </a>
                    </figure>
                @endforeach
            @endforelse
        </div>

    </div>
</section>
