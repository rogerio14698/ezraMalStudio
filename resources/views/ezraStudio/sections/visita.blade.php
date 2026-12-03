{{--
|--------------------------------------------------------------------------
| SECCIÓN 2 · VISITA (el taller: datos, horarios y ubicación)
|--------------------------------------------------------------------------
| Datos:
|   - Textos, foto y datos 2×2: panel → Web → Ajustes de la web → Secciones → Visita.
|   - Horarios, dirección y mapa: panel → Web → Ajustes de la web → Pie y contacto ($footer).
| Sin contenido guardado no se muestra. Los datos de partida los cargan los seeders.
--}}
@php
    $seccion = $secciones['visita'] ?? null;
    $horarios = collect($footer?->horario ?? [])
        ->map(fn ($fila) => ['dia' => $fila['dias'] ?? '', 'hora' => $fila['horas'] ?? ''])
        ->filter(fn ($fila) => $fila['dia'] || $fila['hora']);
    $direccion = $footer?->address;
    $mapa = $footer?->google_maps_url ?: ($direccion ? 'https://www.google.com/maps/search/?api=1&query=' . urlencode($direccion) : null);
@endphp

@if ($seccion || $horarios->isNotEmpty() || $direccion)
    <section class="section visit" id="visita" aria-labelledby="visita-titulo">
        <div class="container visit__grid">

            {{-- Foto grande del espacio --}}
            @if ($seccion?->imagen)
                <div class="visit__visual photo">
                    <a class="visit__zoom" href="{{ \App\Support\Media::url($seccion->imagen) }}" data-lightbox
                        data-preview="{{ \App\Support\Media::largeUrl($seccion->imagen, $seccion->imagen_variants) }}"
                        data-caption="{{ $seccion->imagen_alt }}"
                        aria-label="Ampliar imagen{{ $seccion->imagen_alt ? ': ' . $seccion->imagen_alt : '' }}">
                        <x-picture :src="$seccion->imagen" :variants="$seccion->imagen_variants" :alt="$seccion->imagen_alt ?? ''"
                            sizes="(min-width: 960px) 55vw, 100vw" />
                    </a>
                </div>
            @endif

            {{-- Texto, datos 2×2 y horarios --}}
            <div class="visit__content">
                @if ($seccion?->etiqueta)
                    <span class="eyebrow">{{ $seccion->etiqueta }}</span>
                @endif
                @if ($seccion?->titulo)
                    <h2 class="section__title" id="visita-titulo">{{ \App\Support\Texto::enfasis($seccion->titulo) }}</h2>
                @endif
                @if ($seccion?->texto)
                    <p class="section__desc">{{ $seccion->texto }}</p>
                @endif

                @if (filled($seccion?->datos))
                    <dl class="visit__facts">
                        @foreach ($seccion->datos as $dato)
                            <div class="visit__fact">
                                <dt>{{ $dato['valor'] ?? '' }}</dt>
                                <dd>{{ $dato['texto'] ?? '' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif

                @if ($horarios->isNotEmpty())
                    <dl class="visit__hours">
                        @foreach ($horarios as $fila)
                            <div class="visit__row">
                                <dt>{{ $fila['dia'] }}</dt>
                                <dd>{{ $fila['hora'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif

                @if ($direccion)
                    <div class="visit__place">
                        <p><strong>Dónde:</strong> {{ $direccion }}</p>
                        <a class="btn btn--outline" href="{{ $mapa }}" target="_blank" rel="noopener">Ver la zona</a>
                    </div>
                @endif
            </div>

        </div>
    </section>
@endif
